---
type: review
title: Revisión — Gestión de pacientes
timestamp: 2026-12-23T19:10:00Z
topic: sdd
slug: patient-management
status: passed
---

# Revisión — Gestión de pacientes

La revisión final confirmó que la edición directa rechaza pacientes archivados, la búsqueda escapa
comodines con una expresión válida entre SQLite y MySQL, y el bloqueo de archivo/reprogramación
usa un orden consistente con recursos de paciente y cita.
