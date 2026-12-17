# SmartExam – YOLO + PHP Native

Détection d'objets pouvant être associés à une tentative de triche : **cell phone, book, laptop**.
Le projet utilise YOLOv8n pré-entraîné sur COCO. Le fichier `yolov8n.pt` est téléchargé automatiquement par Ultralytics au premier lancement : il n'est pas inclus dans cette archive.

## Architecture
- `detector/`: capture caméra, détection YOLO, création de clips MP4 et envoi HTTP.
- `php_api/`: endpoint PHP recevant les clips et enregistrant les alertes.
- `admin/`: tableau de bord protégé par session pour consulter et lire les clips.
- `database/schema.sql`: base MySQL.

## 1. Prérequis
- Python 3.10 ou 3.11 recommandé
- PHP 8.1+ avec extensions `pdo_mysql`, `fileinfo`
- MySQL / MariaDB
- XAMPP possible pour PHP + MySQL
- Webcam ou caméra accessible depuis le PC exécutant Python

## 2. Installer le backend PHP
1. Copiez `php_api/` et `admin/` dans le dossier web, par exemple `C:/xampp/htdocs/smartexam/`.
2. Créez la base et les tables en important `database/schema.sql` dans phpMyAdmin.
3. Modifiez `php_api/config.php` : identifiants MySQL et `API_TOKEN`.
4. Dans `admin/config.php`, mettez les mêmes paramètres de base de données.
5. Ouvrez `http://localhost/smartexam/admin/setup_admin.php` une seule fois, créez le compte administrateur, puis supprimez ce fichier.
6. Vérifiez que `php_api/uploads/` est accessible en écriture par Apache.

**Important :** utilisez un vrai token long et aléatoire. Ne publiez jamais le dossier sur Internet sans HTTPS, configuration serveur et protection appropriées.

## 3. Installer le détecteur Python
Dans un terminal, ouvrez le dossier `detector` :

```bash
py -m venv .venv
Set-ExecutionPolicy -Scope CurrentUser -ExecutionPolicy RemoteSigned
.venv\Scripts\Activate.ps1
python -m pip install --upgrade pip
pip install -r requirements.txt
python -m pip install imageio-ffmpeg
```

Linux/macOS :
```bash
python3 -m venv .venv
source .venv/bin/activate
pip install -r requirements.txt
```

## 4. Configurer et lancer
Modifiez `detector/config.json` :
- `source`: `0` pour webcam par défaut, ou chemin vidéo/indice caméra
- `api_url`: URL complète vers `php_api/upload_clip.php`
- `api_token`: même valeur que dans `php_api/config.php`
- `confidence`: seuil de détection
- `pre_seconds` / `post_seconds`: durée avant/après l'événement

Lancez :
```bash
python detector.py
```
Quitter avec `q`.

Le premier lancement télécharge `yolov8n.pt`. Pour GPU NVIDIA, installez une version de PyTorch compatible avec votre CUDA depuis le sélecteur officiel PyTorch avant d'installer `ultralytics`. Le script utilise automatiquement CUDA si disponible, sinon CPU.

## 5. Classes COCO utilisées
- `cell phone` : classe COCO 67
- `laptop` : classe COCO 63
- `book` : classe COCO 73

Le modèle est pré-entraîné pour détecter les objets, pas pour déterminer l'intention d'un étudiant. Une détection est donc une **alerte à vérifier**, pas une preuve de triche. Un livre ou un ordinateur peut être autorisé selon les règles de l'examen.

## 6. Clips
Le détecteur conserve les dernières images en mémoire. Lorsqu'un objet cible est détecté, il crée un clip contenant les images précédant l'événement et celles qui suivent, puis l'envoie à PHP. Les alertes rapprochées sont regroupées pour limiter les doublons.

## Dépannage
- `ModuleNotFoundError: ultralytics`: activez le venv puis `pip install -r requirements.txt`.
- Webcam noire : changez `source` (0, 1, etc.) et vérifiez les permissions.
- `401 Unauthorized` : vérifiez que `api_token` est identique côté Python et PHP.
- Erreur upload : vérifiez `upload_max_filesize`, `post_max_size` et les droits d'écriture.
- Détection lente : commencez avec `yolov8n.pt`, baissez `imgsz` à 640 ou 512 et vérifiez `device`.
