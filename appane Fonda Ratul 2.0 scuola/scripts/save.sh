#!/bin/bash

# Ottiene il percorso assoluto della cartella del progetto
SOURCE_DIR="$(cd "$(dirname "$0")/.." && pwd)"
# Nome della cartella del progetto
PROJECT_NAME=$(basename "$SOURCE_DIR")
# Percorso di destinazione in XAMPP
DEST_DIR="/Applications/XAMPP/xamppfiles/htdocs/$PROJECT_NAME"

echo "Sincronizzazione in corso verso: $DEST_DIR..."

# Crea la directory di destinazione se non esiste
mkdir -p "$DEST_DIR"

# Sincronizza i file escludendo la cartella scripts stessa e file temporanei
rsync -av --delete \
    --exclude 'scripts/' \
    --exclude '.DS_Store' \
    --exclude '.git/' \
    "$SOURCE_DIR/" "$DEST_DIR/"

# Assicura i permessi di scrittura sulla cartella photo in XAMPP
chmod -R 777 "$DEST_DIR/photo"

echo "✅ Progetto salvato e permessi cartella photo impostati correttamente!"
