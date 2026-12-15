#!/usr/bin/env python3
"""Extrae de la RPT del Área (PDF de 88 páginas, 30.09.2026) SOLO lo estructural: las líneas de unidad
(código, código DEP, nombre, primer puesto) y las cadenas de cabecera de cada página.
NO copia ningún dato personal: ni nombres de ocupantes, ni vinculación, ni género, ni retribuciones.

Uso: python3 extraer_rpt.py volcado_texto_rpt.txt
(volcado de texto del PDF, una línea por renglón; así se obtuvo con la herramienta de lectura de PDF. El PDF
original contiene nombres de personas y no se guarda en el repositorio.)
Escribe fuentes/rpt-area-2026-09-30-unidades.csv y fuentes/rpt-area-2026-09-30-cabeceras.csv."""
import csv, os, re, sys

BASE = os.path.dirname(os.path.abspath(__file__))
L = open(sys.argv[1], encoding='utf-8').read().split('\n')
UNIDAD = re.compile(r'^(\d{8})\s+DEP:\s*(\S+)\s+(.+?)\s+(\d{6})\s+(\d{5})\s*$')
PUESTO = re.compile(r'^30\d{6}\s+(.+?)\s+\d{2}\s+[\d.]+,\d\d €')
CADENA = re.compile(r'^(\d{8})\s+(\S+)\s+(.+?)\s*$')

unidades, cabeceras = [], []
pagina, en_cab = 0, False
for i, l in enumerate(L):
    if l.startswith('Relación de Puestos de Trabajo'):
        pagina += 1; en_cab = True; continue
    if en_cab:
        if l.startswith('IDENTIFICACIÓN'):
            en_cab = False
            continue
        m = CADENA.match(l)
        if m: cabeceras.append([pagina, m.group(1), m.group(2), m.group(3)])
        continue
    m = UNIDAD.match(l)
    if m:
        primer = ''
        for j in range(i + 1, min(i + 40, len(L))):
            if UNIDAD.match(L[j]): break
            p = PUESTO.match(L[j])
            if p: primer = re.sub(r'\s+', ' ', p.group(1)).strip(); break
        unidades.append([len(unidades) + 1, pagina, m.group(1), m.group(2), re.sub(r'\s+', ' ', m.group(3)).strip(), primer])

def escribe(nombre, cab, filas):
    with open(os.path.join(BASE, 'fuentes', nombre), 'w', newline='', encoding='utf-8') as fh:
        w = csv.writer(fh, delimiter=';'); w.writerow(cab); w.writerows(filas)
escribe('rpt-area-2026-09-30-unidades.csv', ['orden', 'pagina', 'codigo', 'dep', 'nombre', 'primer_puesto'], unidades)
escribe('rpt-area-2026-09-30-cabeceras.csv', ['pagina', 'codigo', 'dep', 'nombre'], cabeceras)
print(len(unidades), 'unidades;', len(cabeceras), 'líneas de cabecera;', pagina, 'páginas')
