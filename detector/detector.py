import cv2
import json
import time
import os
import argparse
import platform
from collections import deque
from datetime import datetime
import requests
from ultralytics import YOLO
import subprocess
import imageio_ffmpeg

# COCO class IDs: laptop=63, cell phone=67, book=73
TARGETS = {63: "laptop", 67: "phone", 73: "book"}

def open_camera(source):
    if isinstance(source, str) and source.isdigit():
        source = int(source)
    if platform.system() == "Windows" and isinstance(source, int):
        cap = cv2.VideoCapture(source, cv2.CAP_DSHOW)
    else:
        cap = cv2.VideoCapture(source)
    return cap

def main():
    parser = argparse.ArgumentParser(description="SmartExam YOLO object alert detector")
    parser.add_argument("--config", default="config.json")
    args = parser.parse_args()

    with open(args.config, "r", encoding="utf-8") as f:
        cfg = json.load(f)

    source = cfg.get("source", 0)
    cap = open_camera(source)
    if not cap.isOpened():
        raise RuntimeError(f"Impossible d'ouvrir la source vidéo: {source}")

    fps = cap.get(cv2.CAP_PROP_FPS)
    if not fps or fps < 1 or fps > 120:
        fps = 25.0

    pre_seconds = max(0, float(cfg.get("pre_seconds", 5)))
    post_seconds = max(1, float(cfg.get("post_seconds", 5)))
    pre_frames = int(fps * pre_seconds)
    post_frames = int(fps * post_seconds)
    history = deque(maxlen=max(1, pre_frames))
    active_frames = None
    active_labels = set()
    active_started = None
    last_event_time = 0.0
    cooldown = float(cfg.get("cooldown_seconds", 10))
    confidence = float(cfg.get("confidence", 0.45))
    output_dir = cfg.get("output_dir", "clips")
    os.makedirs(output_dir, exist_ok=True)

    model = YOLO(cfg.get("model", "yolov8n.pt"))
    device_cfg = cfg.get("device", "auto")
    device = 0 if device_cfg == "auto" and __import__("torch").cuda.is_available() else (
        "cpu" if device_cfg == "auto" else device_cfg
    )
    print(f"[SmartExam] Modèle chargé. Device={device}. Classes ciblées={list(TARGETS.values())}")

    def upload_clip(path, labels, started):
        filename = os.path.basename(path)
        data = {
            "detected_objects": ",".join(sorted(labels)),
            "detected_at": started.strftime("%Y-%m-%d %H:%M:%S"),
            "camera_name": "Camera 1"
        }
        headers = {"Authorization": "Bearer " + cfg["api_token"]}
        try:
            with open(path, "rb") as clip:
                response = requests.post(
                    cfg["api_url"], headers=headers, data=data,
                    files={"clip": (filename, clip, "video/mp4")}, timeout=120
                )
            print(f"[API] HTTP {response.status_code}: {response.text[:300]}")
            response.raise_for_status()
        except Exception as exc:
            print(f"[API] Échec de l'envoi du clip {filename}: {exc}")

    
    def save_event(frames, labels, started):
        if not frames:
            return

        h, w = frames[0].shape[:2]
        stamp = started.strftime("%Y%m%d_%H%M%S")

        # Original video
        raw_path = os.path.join(
            output_dir, f"alert_{stamp}_raw.mp4"
        )

        # Browser-compatible video
        final_path = os.path.join(
            output_dir, f"alert_{stamp}.mp4"
        )

        writer = cv2.VideoWriter(
            raw_path,
            cv2.VideoWriter_fourcc(*"mp4v"),
            fps,
            (w, h)
        )

        for frame in frames:
            if frame.shape[:2] != (h, w):
                frame = cv2.resize(frame, (w, h))
            writer.write(frame)

        writer.release()

        # Convert MP4V to H.264
        try:
            ffmpeg_exe = imageio_ffmpeg.get_ffmpeg_exe()

            command = [
                ffmpeg_exe,
                "-y",
                "-i", raw_path,
                "-c:v", "libx264",
                "-preset", "fast",
                "-crf", "23",
                "-pix_fmt", "yuv420p",
                "-movflags", "+faststart",
                final_path
            ]

            subprocess.run(
                command,
                check=True,
                capture_output=True,
                text=True
            )

            print(f"[VIDEO] H.264 créé: {final_path}")

            # Send compatible video to PHP API
            upload_clip(final_path, labels, started)

        except subprocess.CalledProcessError as exc:
            print("[FFMPEG ERROR]", exc.stderr[-1000:])

        except FileNotFoundError:
            print("[ERROR] FFmpeg introuvable. Vérifie son installation.")

        finally:
            if os.path.exists(raw_path):
                os.remove(raw_path)


    try:
        while True:
            ok, frame = cap.read()
            if not ok:
                print("[CAMERA] Fin de la source ou image indisponible.")
                break

            now = time.time()
            result = model.predict(
                frame, conf=confidence, imgsz=int(cfg.get("imgsz", 640)),
                classes=list(TARGETS.keys()), device=device, verbose=False
            )[0]

            found = set()
            annotated = frame.copy()
            for box in result.boxes:
                cls_id = int(box.cls.item())
                label = TARGETS.get(cls_id)
                if not label:
                    continue
                found.add(label)
                x1, y1, x2, y2 = map(int, box.xyxy[0].tolist())
                score = float(box.conf.item())
                cv2.rectangle(annotated, (x1, y1), (x2, y2), (0, 0, 255), 2)
                cv2.putText(annotated, f"{label} {score:.2f}", (x1, max(25, y1-8)),
                            cv2.FONT_HERSHEY_SIMPLEX, 0.7, (0, 0, 255), 2)

            history.append(annotated.copy())

            # Start a new event only when no event is active and cooldown has passed.
            if found and active_frames is None and (now - last_event_time) >= cooldown:
                active_frames = list(history)
                active_labels = set(found)
                active_started = datetime.now()
                remaining = post_frames
                print(f"[ALERTE] Détection: {', '.join(sorted(found))}")

            elif active_frames is not None:
                active_frames.append(annotated.copy())
                active_labels.update(found)
                remaining -= 1
                if remaining <= 0:
                    save_event(active_frames, active_labels, active_started)
                    active_frames = None
                    active_labels = set()
                    active_started = None
                    last_event_time = now

            if cfg.get("show_window", True):
                cv2.imshow("SmartExam - YOLO Cheat Object Detection", annotated)
                if cv2.waitKey(1) & 0xFF == ord("q"):
                    break

    finally:
        # Save any event already in progress on exit.
        if active_frames:
            save_event(active_frames, active_labels, active_started)
        cap.release()
        cv2.destroyAllWindows()

if __name__ == "__main__":
    main()
