#!/usr/bin/env bash
# Script para poblar automaticamente el tablero publico Roadmap de GastroHub (Revision 1)
# en GitHub Projects (https://github.com/users/ferodlob12/projects/1) con las 4 fases,
# las 14 subtareas, fechas exactas alineadas al 09/12/2026 y responsables.
#
# Requisito previo (una sola vez en local):
#   gh auth refresh -s project,read:project
set -euo pipefail

OWNER="ferodlob12"
PROJECT_NUMBER=1

echo "Consultando proyecto #$PROJECT_NUMBER de @$OWNER..."
PROJECT_ID=$(gh project view "$PROJECT_NUMBER" --owner "$OWNER" --format json --jq '.id')

# Obtener o crear campos Fase y Responsable
FIELDS_JSON=$(gh project field-list "$PROJECT_NUMBER" --owner "$OWNER" --format json)
START_FIELD_ID=$(echo "$FIELDS_JSON" | jq -r '.fields[] | select(.name=="Start date") | .id')
TARGET_FIELD_ID=$(echo "$FIELDS_JSON" | jq -r '.fields[] | select(.name=="Target date") | .id')
STATUS_FIELD_ID=$(echo "$FIELDS_JSON" | jq -r '.fields[] | select(.name=="Status") | .id')
DONE_OPTION_ID=$(echo "$FIELDS_JSON" | jq -r '.fields[] | select(.name=="Status") | .options[] | select(.name=="Done") | .id')

if ! echo "$FIELDS_JSON" | jq -e '.fields[] | select(.name=="Fase")' >/dev/null; then
  gh project field-create "$PROJECT_NUMBER" --owner "$OWNER" --name "Fase" --data-type SINGLE_SELECT \
    --single-select-options "Fase 1: Planificación inicial y entorno,Fase 2: Análisis de datos y BBDD,Fase 3: Diseño de arquitectura e interfaces,Fase 4: Codificación MVP y Revisión 1" >/dev/null
fi
if ! echo "$FIELDS_JSON" | jq -e '.fields[] | select(.name=="Responsable")' >/dev/null; then
  gh project field-create "$PROJECT_NUMBER" --owner "$OWNER" --name "Responsable" --data-type SINGLE_SELECT \
    --single-select-options "Fernando Rodríguez,Darío García,Fernando y Darío" >/dev/null
fi

FIELDS_JSON=$(gh project field-list "$PROJECT_NUMBER" --owner "$OWNER" --format json)
FASE_FIELD_ID=$(echo "$FIELDS_JSON" | jq -r '.fields[] | select(.name=="Fase") | .id')
RESP_FIELD_ID=$(echo "$FIELDS_JSON" | jq -r '.fields[] | select(.name=="Responsable") | .id')

add_task() {
  local fase="$1" title="$2" start="$3" end="$4" resp="$5"
  local fase_opt resp_opt item_id
  fase_opt=$(echo "$FIELDS_JSON" | jq -r --arg n "$fase" '.fields[] | select(.name=="Fase") | .options[] | select(.name==$n) | .id')
  resp_opt=$(echo "$FIELDS_JSON" | jq -r --arg n "$resp" '.fields[] | select(.name=="Responsable") | .options[] | select(.name==$n) | .id')

  item_id=$(gh project item-create "$PROJECT_NUMBER" --owner "$OWNER" \
    --title "$title" \
    --body "$fase | Responsable: $resp | $start a $end" \
    --format json --jq '.id')

  gh project item-edit --project-id "$PROJECT_ID" --id "$item_id" --field-id "$START_FIELD_ID" --date "$start" >/dev/null
  gh project item-edit --project-id "$PROJECT_ID" --id "$item_id" --field-id "$TARGET_FIELD_ID" --date "$end" >/dev/null
  gh project item-edit --project-id "$PROJECT_ID" --id "$item_id" --field-id "$FASE_FIELD_ID" --single-select-option-id "$fase_opt" >/dev/null
  gh project item-edit --project-id "$PROJECT_ID" --id "$item_id" --field-id "$RESP_FIELD_ID" --single-select-option-id "$resp_opt" >/dev/null
  gh project item-edit --project-id "$PROJECT_ID" --id "$item_id" --field-id "$STATUS_FIELD_ID" --single-select-option-id "$DONE_OPTION_ID" >/dev/null
  echo "  + $title ($start -> $end)"
}

add_task "Fase 1: Planificación inicial y entorno" "T1.1 Constitución del equipo (2 socios), repo Git y tablero GitHub Projects" "2026-11-16" "2026-11-18" "Fernando y Darío"
add_task "Fase 1: Planificación inicial y entorno" "T1.2 Revisión del anteproyecto, empresa tipo y licencias software" "2026-11-18" "2026-11-20" "Darío García"
add_task "Fase 1: Planificación inicial y entorno" "T1.3 Entorno Docker Compose (Apache 2.4, PHP 8.3, MySQL 8, phpMyAdmin)" "2026-11-19" "2026-11-22" "Fernando Rodríguez"

add_task "Fase 2: Análisis de datos y BBDD" "T2.1 Requisitos de Información (17 conjuntos, relaciones y reglas)" "2026-11-23" "2026-11-25" "Fernando y Darío"
add_task "Fase 2: Análisis de datos y BBDD" "T2.2 Diseño del Esquema Conceptual MER y leyenda formal de símbolos" "2026-11-25" "2026-11-27" "Fernando Rodríguez"
add_task "Fase 2: Análisis de datos y BBDD" "T2.3 Esquema Lógico Relacional en 3FN (19 tablas, notación Crow's Foot)" "2026-11-27" "2026-11-30" "Fernando Rodríguez"
add_task "Fase 2: Análisis de datos y BBDD" "T2.4 Script SQL físico y datos semilla BEDCA/UE en MySQL 8 + phpMyAdmin" "2026-11-30" "2026-12-02" "Fernando Rodríguez"

add_task "Fase 3: Diseño de arquitectura e interfaces" "T3.1 Patrón MVC clásico (Laravel Blade), carpetas y convención de nombres" "2026-12-01" "2026-12-03" "Fernando y Darío"
add_task "Fase 3: Diseño de arquitectura e interfaces" "T3.2 Diseño táctil en Figma de las 4 vistas (Cliente, Sala, KDS, Reparto)" "2026-12-02" "2026-12-06" "Darío García"
add_task "Fase 3: Diseño de arquitectura e interfaces" "T3.3 Interfaz de inicio de sesión multirol con selector de establecimiento" "2026-12-05" "2026-12-07" "Darío García"

add_task "Fase 4: Codificación MVP y Revisión 1" "T4.1 Modelos Eloquent, AuthController y sesiones Laravel con BCrypt" "2026-12-04" "2026-12-06" "Fernando Rodríguez"
add_task "Fase 4: Codificación MVP y Revisión 1" "T4.2 Plantillas Laravel Blade, CSS táctil y JS nativo (fetch) para 4 vistas" "2026-12-05" "2026-12-07" "Darío García"
add_task "Fase 4: Codificación MVP y Revisión 1" "T4.3 Pruebas extremo a extremo del login contra MySQL 8 y capturas" "2026-12-07" "2026-12-08" "Fernando y Darío"
add_task "Fase 4: Codificación MVP y Revisión 1" "T4.4 Memoria v1.0.0, carpeta resources y empaquetado Grupo01_REV01" "2026-12-08" "2026-12-09" "Fernando y Darío"

echo "Listo. Abre https://github.com/users/$OWNER/projects/$PROJECT_NUMBER en vista Roadmap agrupada por Fase."
