#!/usr/bin/env python3
"""Validador del borrador de paquete Madrid (UO y centros).
Uso: python validar.py [ruta_repo_vida]   (por defecto /workspace/vida-project/vida)
Lee el repo en solo lectura para obtener tipos de UO, tipos de centro, distritos y barrios."""
import os, re, sys, csv, collections
try:
    import yaml
except ImportError:
    sys.exit('Falta PyYAML: usa .venv/bin/python validar.py')

BASE = os.path.dirname(os.path.abspath(__file__))
# Por defecto: el repo en ../../../vida cuando este paquete vive en docs/referencia/madrid/; si no, /workspace/vida-project/vida
_rel = os.path.normpath(os.path.join(BASE, '..', '..', '..', 'vida'))
REPO = sys.argv[1] if len(sys.argv) > 1 else (_rel if os.path.isdir(os.path.join(_rel, 'Modules')) else '/workspace/vida-project/vida')
errores, avisos = [], []
E = errores.append
W = avisos.append

def leer(p): return open(os.path.join(REPO, p), encoding='utf-8').read()
tipos_uo = set(re.findall(r"'codigo'\s*=>\s*'([a-z_]+)'", leer('database/seeders/TiposUnidadOrganizativaSeeder.php')))
# Tipos de centro, distritos y barrios: desde la fase 2 viven en el paquete de Madrid del repo (database/municipios/madrid/);
# antes, en los seeders. Se prueba primero el paquete y, si no está, los seeders antiguos.
PAQ = os.path.join(REPO, 'database', 'municipios', 'madrid')
if os.path.isfile(os.path.join(PAQ, 'centros', 'tipos_centro.yaml')):
    tipos_centro = {t['codigo'] for t in yaml.safe_load(open(os.path.join(PAQ, 'centros', 'tipos_centro.yaml'), encoding='utf-8'))['tipos_centro']}
    distritos = {r['codigo'] for r in csv.DictReader(open(os.path.join(PAQ, 'territorio', 'distritos.csv'), encoding='utf-8-sig'), delimiter=';')}
    _barrios_csv = os.path.join(PAQ, 'territorio', 'barrios.csv')
else:
    cat = leer('Modules/Prestaciones/database/Seeders/CatalogosSistemaSeeder.php')
    bloque = cat[cat.index("'centro.tipo'"):]
    bloque = bloque[:bloque.index(']);')]
    tipos_centro = set(re.findall(r"'clave'\s*=>\s*'([a-z_]+)'", bloque))
    distritos = set(re.findall(r"'codigo'\s*=>\s*'(\d\d)'", leer('Modules/Organizacion/database/seeders/DistritosSeeder.php')))
    _barrios_csv = os.path.join(REPO, 'Modules/Organizacion/database/data/barrios.csv')
barrios = {}
for r in csv.DictReader(open(_barrios_csv, encoding='utf-8-sig'), delimiter=';'):
    barrios[int(r['COD_BAR'])] = int(r['CODDIS'])
TIPOS_NUEVOS = {}   # tipos declarados en centros/tipos_centro_nuevos.yaml (aún no existen en el repo)
TIPO_GESTION = {None, 'municipal_directo', 'municipal_concertado', 'privado_concertado', 'privado_puro'}
assert len(tipos_uo) >= 7 and len(tipos_centro) >= 13 and len(distritos) == 21, (tipos_uo, tipos_centro, distritos)

def carga(p):
    with open(os.path.join(BASE, p), encoding='utf-8') as fh:
        return yaml.safe_load(fh)

def fuente_ok(reg, ctx):
    f = reg.get('fuente') or {}
    de_francisco = str(f.get('fuente', '')).startswith('Francisco Ursua')
    if not f.get('consultado') or not (f.get('url') or de_francisco):
        E(ctx + ': falta fuente.consultado o fuente.url (solo se admite sin url la fuente «Francisco Ursua, ...»)')

# ---- Tipos nuevos ----
_tn = carga('centros/tipos_centro_nuevos.yaml')['tipos_centro_nuevos']
for t in _tn:
    if t['codigo'] in tipos_centro: W('Tipo nuevo ' + t['codigo'] + ' ya incorporado al paquete del repo (tipos_centro.yaml): el dato de referencia lo conserva como metadato')
    if not re.fullmatch(r'[a-z]+(_[a-z]+)*', t['codigo']): E('Tipo nuevo ' + t['codigo'] + ': el código debe ser snake_case como los 13 del repo')
    if not t.get('nombre') or not t.get('siglas'): E('Tipo nuevo ' + t['codigo'] + ': falta nombre o siglas')
    if not t.get('tipo_nuevo'): E('Tipo nuevo ' + t['codigo'] + ': falta tipo_nuevo: true')
    fuente_ok(t, 'Tipo nuevo ' + t['codigo'])
    TIPOS_NUEVOS[t['codigo']] = t

# ---- Tipos de UO nuevos ----
TIPOS_UO_NUEVOS = {}
for t in carga('organizacion/tipos_uo_nuevos.yaml')['tipos_uo_nuevos']:
    if t['codigo'] in tipos_uo: W('Tipo de UO nuevo ' + t['codigo'] + ' ya incorporado a TiposUnidadOrganizativaSeeder: el dato de referencia lo conserva como metadato')
    if not re.fullmatch(r'[a-z]+(_[a-z]+)*', t['codigo']): E('Tipo de UO nuevo ' + t['codigo'] + ': el código debe ser snake_case como los del repo')
    if not t.get('nombre') or not t.get('tipo_nuevo'): E('Tipo de UO nuevo ' + t['codigo'] + ': falta nombre o tipo_nuevo: true')
    fuente_ok(t, 'Tipo de UO nuevo ' + t['codigo'])
    TIPOS_UO_NUEVOS[t['codigo']] = t
# Qué tipo de padre admite cada tipo de UO (la jerarquía de la RPT: Área > Coordinación > DG > SG > Servicio > Departamento)
PADRES = {'ayuntamiento': set(), 'area_gobierno': {'ayuntamiento'}, 'distrito': {'ayuntamiento'}, 'coordinacion': {'area_gobierno'}, 'dg': {'coordinacion'},
          'sg': {'dg'}, 'servicio': {'sg'}, 'departamento': {'sg', 'servicio', 'distrito'}}
ORIGENES = {'organigrama-2026-09-01', 'rpt-2026-09-30', 'rpt-juntas-2026-03-31'}
# La RPT del Área solo se guarda como extracto de líneas de unidad: sin nombres de personas ni otros datos personales
RPT_CSV = {'rpt-area-2026-09-30-unidades.csv': ['orden', 'pagina', 'codigo', 'dep', 'nombre', 'primer_puesto'],
           'rpt-area-2026-09-30-cabeceras.csv': ['pagina', 'codigo', 'dep', 'nombre']}
rpt_unidades = {}
for f, cols in RPT_CSV.items():
    with open(os.path.join(BASE, 'fuentes', f), encoding='utf-8', newline='') as fh:
        rd = csv.DictReader(fh, delimiter=';')
        if rd.fieldnames != cols: E('fuentes/' + f + ': columnas distintas de las permitidas (' + ','.join(cols) + '): no se guardan más datos de la RPT')
        for row in rd:
            if f.endswith('unidades.csv'): rpt_unidades[row['codigo']] = row['nombre']

# ---- UO ----
uos = carga('organizacion/uo.yaml')['unidades_organizativas']
cod_uo = collections.Counter(u['codigo'] for u in uos)
for c, n in cod_uo.items():
    if n > 1: E('UO duplicada (codigo): ' + c)
for nm, n in collections.Counter(u['nombre'] for u in uos).items():
    if n > 1: E('UO duplicada (nombre): ' + nm)
idx = {u['codigo']: u for u in uos}
for u in uos:
    ctx = 'UO ' + u['codigo']
    if u['tipo'] in TIPOS_UO_NUEVOS:
        if not u.get('tipo_nuevo'): E(ctx + ': tipo ' + u['tipo'] + ' es nuevo y falta tipo_nuevo: true')
    elif u['tipo'] not in tipos_uo: E(ctx + ': tipo inexistente (ni en el repo ni en tipos_uo_nuevos.yaml): ' + str(u['tipo']))
    elif u.get('tipo_nuevo'): E(ctx + ': tipo_nuevo: true pero ' + str(u['tipo']) + ' ya existe en el repo')
    # la UO se reconoce por código (8 dígitos de la RPT/organigrama), no por nombre
    if not isinstance(u['codigo'], str) or not re.fullmatch(r'\d{8}', u['codigo']): E(ctx + ': el código debe ser una cadena de 8 dígitos (código de la RPT/organigrama)')
    if u.get('origen') not in ORIGENES: E(ctx + ': origen ausente o desconocido: ' + str(u.get('origen')))
    if u.get('origen') == 'rpt-2026-09-30' and u['tipo'] != 'area_gobierno':
        if u['codigo'] not in rpt_unidades and u['tipo'] != 'dg': E(ctx + ': no está entre las líneas de unidad extraídas de la RPT')
        elif u['tipo'] != 'dg' and rpt_unidades[u['codigo']] != u['nombre']: E(ctx + ': el nombre no coincide con la RPT: ' + rpt_unidades[u['codigo']])
    if u['parent'] in idx and u['tipo'] in PADRES and idx[u['parent']]['tipo'] not in PADRES[u['tipo']]:
        E(ctx + ': un ' + u['tipo'] + ' no puede colgar de un ' + idx[u['parent']]['tipo'] + ' (' + str(u['parent']) + ')')
    if u['parent'] is None:
        if u['tipo'] != 'ayuntamiento': E(ctx + ': sin padre y no es ayuntamiento')
    elif u['parent'] not in idx: E(ctx + ': padre inexistente ' + u['parent'])
    if len(u['nombre']) > 200: E(ctx + ': nombre > 200')
    if u.get('nombre_corto') and len(u['nombre_corto']) > 40: E(ctx + ': nombre_corto > 40')
    if u.get('distrito_codigo') and u['distrito_codigo'] not in distritos: E(ctx + ': distrito inválido')
    fuente_ok(u, ctx)
    if str(u['codigo']).startswith('MAD-UO-PROV') and not u.get('pendiente_verificar'): E(ctx + ': código provisional sin pendiente_verificar')
    # ciclos
    vis, p = set(), u['codigo']
    while p:
        if p in vis: E(ctx + ': ciclo en jerarquía'); break
        vis.add(p); p = idx.get(p, {}).get('parent')

# ---- UO excluidas (con motivo; el código no puede estar también en uo.yaml) ----
excluidas = carga('organizacion/uo_excluidas.yaml')['uo_excluidas']
for e in excluidas:
    if not e.get('motivo'): E('UO excluida sin motivo: ' + str(e.get('codigo')))
    if e['codigo'] in idx: E('UO excluida ' + e['codigo'] + ' también está en uo.yaml')
    if e['codigo'] not in rpt_unidades: E('UO excluida ' + e['codigo'] + ': no está en las líneas de unidad de la RPT')
    fuente_ok(e, 'UO excluida ' + e['codigo'])
for c, n in collections.Counter(e['codigo'] for e in excluidas).items():
    if n > 1: E('UO excluida duplicada: ' + c)

# ---- Centros ----
def check_centro(c, ctx, exige_tipo):
    if exige_tipo:
        tc = c.get('tipo_centro')
        if tc in TIPOS_NUEVOS:
            if not c.get('tipo_nuevo'): E(ctx + ': tipo ' + tc + ' es nuevo y falta tipo_nuevo: true')
        elif tc not in tipos_centro: E(ctx + ': tipo_centro inexistente (ni en el repo ni en tipos_centro_nuevos.yaml): ' + str(tc))
        elif c.get('tipo_nuevo') and tc not in TIPOS_NUEVOS: E(ctx + ': tipo_nuevo: true pero ' + str(tc) + ' ya existe en el repo')
        if c.get('uo') not in idx: E(ctx + ': UO inexistente: ' + str(c.get('uo')))
    else:
        if c.get('tipo_centro') is not None: E(ctx + ': en no_encajan no debe llevar tipo_centro')
        for t in str(c.get('tipo_sugerido') or '').split('|'):
            if t and t not in tipos_centro and t not in TIPOS_NUEVOS: E(ctx + ': tipo_sugerido inexistente: ' + t)
        if c.get('uo_sugerida') and c['uo_sugerida'] not in idx: E(ctx + ': uo_sugerida inexistente')
    if c.get('tipo_gestion') not in TIPO_GESTION: E(ctx + ': tipo_gestion inválido')
    d, b = c.get('distrito_codigo'), c.get('barrio_codigo')
    if d is None:
        if not c.get('pendiente_verificar'): E(ctx + ': sin distrito y sin pendiente_verificar')
    elif d not in distritos: E(ctx + ': distrito inválido ' + str(d))
    if b is not None:
        if not re.fullmatch(r'\d{3}', b): E(ctx + ': barrio_codigo no tiene 3 dígitos: ' + b)
        elif int(b) not in barrios: E(ctx + ': barrio inexistente en barrios.csv: ' + b)
        elif barrios[int(b)] != int(d): E(ctx + ': barrio ' + b + ' no pertenece al distrito ' + str(d))
    if len(c['nombre']) > 200: E(ctx + ': nombre > 200')
    if c.get('telefono') and len(c['telefono']) > 30: E(ctx + ': telefono > 30')
    if c.get('codigo_postal') and not re.fullmatch(r'28\d{3}', c['codigo_postal']): W(ctx + ': código postal raro ' + c['codigo_postal'])
    lat, lng = c.get('coordenadas_lat'), c.get('coordenadas_lng')
    if lat is not None and not (40.2 < lat < 40.7 and -3.95 < lng < -3.5): W(ctx + ': coordenadas fuera de Madrid')
    if lat is None: W(ctx + ': sin coordenadas')
    if not c.get('direccion_texto') and not c.get('pendiente_verificar'): E(ctx + ': sin dirección y sin pendiente_verificar')
    fuente_ok(c, ctx)

centros = carga('centros/centros.yaml')['centros']
noenc = carga('centros/no_encajan.yaml')['centros_sin_tipo_vida']
excl = carga('centros/excluidos.yaml')['excluidos']
todos = [c['codigo'] for c in centros + noenc + excl]
for c, n in collections.Counter(todos).items():
    if n > 1: E('Centro duplicado (codigo) entre ficheros: ' + c)
for (nm, dirx), n in collections.Counter((c['nombre'], c.get('direccion_texto')) for c in centros).items():
    if n > 1: E('Centro duplicado (nombre+dirección): ' + nm)
for nm, n in collections.Counter(c['nombre'] for c in centros).items():
    if n > 1: E('Centro duplicado (nombre): ' + nm)
for c in centros: check_centro(c, 'Centro ' + c['codigo'], True)
for c in noenc: check_centro(c, 'NoEncaja ' + c['codigo'], False)
for c in excl:
    if not c.get('motivo'): E('Excluido sin motivo: ' + c['codigo'])
    fuente_ok(c, 'Excluido ' + c['codigo'])

print('Repo:', REPO)
print('Tipos UO repo:', len(tipos_uo), '| tipos centro repo:', len(tipos_centro), '| distritos:', len(distritos), '| barrios:', len(barrios))
print('UO:', len(uos), dict(collections.Counter(u['tipo'] for u in uos)), '| excluidas:', len(excluidas), '| tipos de UO nuevos:', sorted(TIPOS_UO_NUEVOS))
print('Tipos nuevos:', sorted(TIPOS_NUEVOS), '| centros con tipo nuevo:', sum(1 for c in centros if c.get('tipo_nuevo')))
print('Centros:', len(centros), dict(collections.Counter(c['tipo_centro'] for c in centros)))
print('Pendientes de verificar:', sum(1 for c in centros if c.get('pendiente_verificar')))
print('No encajan:', len(noenc), '| Excluidos:', len(excl))
print('AVISOS (%d):' % len(avisos)); [print('  -', a) for a in avisos]
print('ERRORES (%d):' % len(errores)); [print('  -', e) for e in errores]
sys.exit(1 if errores else 0)
