"""Estructura del Área de Políticas Sociales, Familia e Igualdad deducida de la RPT (30.09.2026).

Reglas de Francisco Ursua (15/12/2026):
- Fuera la Delegación y la Secretaría General Técnica (páginas 1 a 11 de la RPT). El primer nivel es la Coordinación (10215893).
- El identificador de cada UO es el código de 8 dígitos del principio de la línea. El «DEP:» (CO_nnnn o código antiguo) se ignora.
- Cada página nueva de DG (cabecera de página) empieza una DG nueva. La Oficina Auxiliar de la DG se ignora.
- Solo interesan SG, Servicios y Departamentos (por el nombre de la unidad). Secciones, Unidades, Negociados, Escuelas, etc. quedan fuera,
  también las que tengan Adjunto a Departamento o Jefe de División como primer puesto.
- Jerarquía por el orden del documento: tras una SG, sus unidades hasta otra SG o una DG nueva. Un Servicio contiene lo que le sigue hasta otro Servicio
  o una unidad de rango superior; un Departamento antes de cualquier Servicio cuelga de la SG.
- Los Servicios de Coordinación Jurídico Administrativa (con y sin guion) son apoyo a la gestión de la SG: no entran en VIDA. Sus Departamentos:
  los claramente de apoyo (jurídico, asuntos generales, contratación) se quitan; el resto se recuelga de la SG y se marca para confirmar.
  En la SG de Servicios Sociales y Emergencia Social (10207500) todos los Departamentos cuelgan de la SG.
"""
import csv, os, re

JURIDICO = re.compile(r'^Servicio de Coordinación Jurídico[ -]Administrativa$')
APOYO = re.compile(r'Jur[ií]dic|Asuntos Generales|Contrataci[oó]n', re.I)
COORD = '10215893'
SG_SSES = '10207500'

def lee(base, nombre):
    with open(os.path.join(base, 'fuentes', nombre), encoding='utf-8', newline='') as fh:
        return list(csv.DictReader(fh, delimiter=';'))

def arbol(base):
    unidades = lee(base, 'rpt-area-2026-09-30-unidades.csv')
    cab = lee(base, 'rpt-area-2026-09-30-cabeceras.csv')
    # DG de cada página: la línea de cabecera que sigue a la de la Coordinación
    dg_pagina, coord = {}, None
    por_pagina = {}
    for r in cab: por_pagina.setdefault(int(r['pagina']), []).append(r)
    for p, lineas in por_pagina.items():
        cods = [l['codigo'] for l in lineas]
        if COORD in cods and cods.index(COORD) + 1 < len(lineas):
            dg_pagina[p] = lineas[cods.index(COORD) + 1]
        if COORD in cods: coord = lineas[cods.index(COORD)]
    nodos, excluidas = [], []
    nodos.append(dict(codigo=COORD, nombre=coord['nombre'], tipo='coordinacion', padre='10000040', pagina=int(min(p for p, l in por_pagina.items() if COORD in [x['codigo'] for x in l]))))
    dg = sg = sv = None
    sv_jur = False
    vistos = set()
    for u in unidades:
        p = int(u['pagina']); cod = u['codigo']; nom = u['nombre']
        if p < 13 and not (p == 12): continue   # Delegación y SGT (p.1-11)
        if p == 12: continue                   # la Coordinación en sí y su Oficina Auxiliar
        d = dg_pagina.get(p)
        if d is None: raise SystemExit('Página %d sin DG en la cabecera' % p)
        if d['codigo'] not in vistos:           # cada página nueva de DG empieza una DG nueva
            vistos.add(d['codigo']); dg = d['codigo']; sg = sv = None; sv_jur = False
            nodos.append(dict(codigo=dg, nombre=d['nombre'], tipo='dg', padre=COORD, pagina=p))
        if nom.startswith('Subdirección General'):
            sg, sv, sv_jur = cod, None, False
            nodos.append(dict(codigo=cod, nombre=nom, tipo='sg', padre=dg, pagina=p, primer_puesto=u['primer_puesto']))
        elif re.match(r'Servicio\b', nom):
            sv, sv_jur = cod, bool(JURIDICO.match(nom))
            if sv_jur:
                excluidas.append(dict(codigo=cod, nombre=nom, tipo='servicio', padre=sg, pagina=p, motivo='Servicio de Coordinación Jurídico Administrativa: apoyo a la gestión de la SG, de él no depende ningún centro ni servicio (decisión de Francisco Ursua, 15/12/2026).'))
            else:
                nodos.append(dict(codigo=cod, nombre=nom, tipo='servicio', padre=sg or dg, pagina=p, primer_puesto=u['primer_puesto']))
        elif re.match(r'Departamento\b', nom):
            if sv is None:
                nodos.append(dict(codigo=cod, nombre=nom, tipo='departamento', padre=sg or dg, pagina=p, primer_puesto=u['primer_puesto']))
            elif not sv_jur:
                nodos.append(dict(codigo=cod, nombre=nom, tipo='departamento', padre=sv, pagina=p, primer_puesto=u['primer_puesto']))
            elif APOYO.search(nom):
                excluidas.append(dict(codigo=cod, nombre=nom, tipo='departamento', padre=sv, pagina=p, motivo='Departamento de apoyo (jurídico, asuntos generales o contratación) dentro de un Servicio de Coordinación Jurídico Administrativa (%s): no entra en VIDA.' % sv))
            else:
                nodos.append(dict(codigo=cod, nombre=nom, tipo='departamento', padre=sg, pagina=p, primer_puesto=u['primer_puesto'], recolgado_de=sv))
    return nodos, excluidas
