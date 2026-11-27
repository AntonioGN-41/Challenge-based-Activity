# Códice del Eclipse — Bestiario de Castlevania: Aria of Sorrow

Aplicación web CRUD (PHP 8 + PDO + MySQL/MariaDB + Bootstrap 5) para consultar, filtrar y administrar el bestiario de *Aria of Sorrow*: criaturas, almas tácticas y botines. Bilingüe (ES/EN) y con tema claro/oscuro.

## Estructura

```
codice-eclipse/
├── index.php              # redirige a public/
├── .htaccess
├── config/
│   ├── db.php             # conexión PDO (lee .env)
│   ├── .env               # credenciales (NO subir a repositorios)
│   ├── .env.example
│   └── .htaccess          # Require all denied
├── src/                   # lógica (bloqueado por .htaccess)
│   ├── bootstrap.php  helpers.php  Validator.php
│   └── CreatureRepository.php  LootRepository.php
├── lang/                  # es.php, en.php (diccionarios)
├── sql/database.sql       # esquema + datos
└── public/                # único directorio servido
    ├── index.php  creature_form.php  creature_view.php  creature_delete.php
    ├── loot.php  loot_form.php  loot_delete.php  switch.php
    ├── partials/ (header.php, footer.php)
    └── assets/ (css/app.css, js/app.js)
```

## Instalación (XAMPP / Laragon / LAMP)

Requisitos: PHP 8.0+ con `pdo_mysql`, MySQL 5.7+ o MariaDB 10.3+, Apache.

1. Copia la carpeta `codice-eclipse` a `htdocs` (XAMPP) o `www` (Laragon).
2. Inicia **Apache** y **MySQL** desde el panel de control.
3. Importa la base de datos:
   - **phpMyAdmin:** pestaña *Importar* → elige `sql/database.sql` → *Continuar*. (El script crea la base `codice_eclipse`.)
   - **Terminal:** `mysql -u root -p < sql/database.sql`
4. Revisa `config/.env`. Por defecto usa `root` sin contraseña (XAMPP). Si tu MySQL tiene contraseña, edita `DB_PASS`.
5. Abre `http://localhost/codice-eclipse/` (te redirige a `public/`).

En Laragon con *Auto virtual hosts* puedes apuntar el DocumentRoot a `codice-eclipse/public`; así `config/`, `src/`, `lang/` y `sql/` quedan fuera de la web por completo.

## Funcionalidades

- CRUD de criaturas (11 campos editables) y de sus botines (máx. 2 por criatura: común y raro).
- Borrado con **modal de Bootstrap** (sin `window.confirm`); los botines se eliminan en cascada.
- Búsqueda por nombre/alma/zona, 3 filtros combinables (zona, tipo de alma, normal/jefe) y paginación en servidor que conserva los filtros.
- Sección **Botines y Drops** con `INNER JOIN` entre `criaturas` y `botines` (filtros y paginación).
- Idioma ES/EN (sesión PHP) y tema claro/oscuro (`localStorage`).

## Seguridad

| Medida | Dónde |
|---|---|
| Inyección SQL | PDO con prepares nativos (`ATTR_EMULATE_PREPARES=false`); filtros contra listas blancas |
| XSS | `e()` = `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` en toda salida |
| CSRF | token `bin2hex(random_bytes(32))` en sesión, validado con `hash_equals` en todo POST |
| Credenciales | `config/.env` fuera de `public/` + `.htaccess` con `Require all denied` |
| Validación | HTML5 + JS en cliente y `Validator.php` en servidor |

## Notas sobre los datos (léelas antes de entregar)

Los datos numéricos provienen de una guía comunitaria ([shrines.rpgclassics.com](https://shrines.rpgclassics.com/gba/cvaos/enemies.shtml)). Tiene limitaciones que conviene conocer:

- **112 criaturas** (las formas múltiples de Chaos, Death, Graham y Headhunter se fusionaron; se excluyó a Belmont). El **número de bestiario** sigue el orden alfabético de esa guía, **no** el número oficial del juego.
- La fuente **no incluye nombres de alma ni resistencias**: `nombre_alma` repite el nombre de la criatura (convención habitual del juego, pero no verificada una por una) y `resistencia_elemental` es `Ninguna` en todos los registros. Se pueden corregir desde la propia aplicación.
- La fuente marca "Ability" a Kicker Skeleton; como el esquema solo admite Bullet/Guardian/Enchant/Ninguna, se guardó como `Ninguna`.
- Zonas: se usa la primera zona listada por la fuente (una criatura puede aparecer en varias). Dead Crusader, Gladiator, Mandragora y Ukoback no tenían zona clara y se asignaron por criterio propio.
- Los drops Común/Raro de la fuente son inferidos por la propia página; las **estrellas** no existen en la fuente (regla aplicada: común = 3, raro = 1) y los **efectos** de objetos son resúmenes genéricos redactados para este proyecto.
- Total: 112 criaturas y 95 botines (los botines de jefes y de criaturas sin drop no se incluyen).
- Las descripciones de criaturas están en español; los datos no se traducen, solo la interfaz.
- Bootstrap y Bootstrap Icons se cargan desde CDN (jsDelivr): se requiere conexión a Internet.
