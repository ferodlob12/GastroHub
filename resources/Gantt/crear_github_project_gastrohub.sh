#!/usr/bin/env bash
# Script para publicar automaticamente el tablero Roadmap de GastroHub (Revision 1) en GitHub Projects
set -euo pipefail
OWNER="ferodlob12"
TITLE="GastroHub - Planificacion Proyecto Intermodular (Grupo 01)"
echo "Creando proyecto '$TITLE' en GitHub Projects para @$OWNER..."
gh project create --owner "$OWNER" --title "$TITLE"
echo "Tablero creado. Importa Grupo01_GastroHub_Gantt_REV01_Tabla.csv o activa la vista Roadmap agrupada por Fase."
