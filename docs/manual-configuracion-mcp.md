# Manual de configuración del MCP (`dwcprestamcp`)

Este manual explica cómo instalar, configurar y conectar el servidor MCP que
incluye el módulo **DWC PrestaShop MCP** (`dwcprestamcp`), para poder usar la
tienda desde un cliente de IA (Claude, ChatGPT, Gemini, MCP Inspector).

> Es un servidor MCP **autónomo**: se ejecuta dentro de PrestaShop, expone su
> propio endpoint HTTP autenticado por token y **no** depende de
> `ps_mcp_server`, `ps_accounts` ni `ps_eventbus`.

Módulo: `dwcprestamcp` · Versión: **2.16.0** · Autor: DWC · Licencia: MIT

---

## 1. Requisitos

| Requisito | Valor |
|---|---|
| PrestaShop | **8.2+** o **9.x** |
| PHP | **8.1+** |
| Composer | Necesario para instalar el SDK de MCP en `vendor/` (o usar un ZIP que ya lo incluya) |
| HTTPS | Obligatorio en producción (el token viaja en cada petición) |

---

## 2. Instalación

### 2.1. Colocar el módulo y sus dependencias

Desde la raíz de la tienda:

```bash
git clone https://github.com/ximo13/dwcprestamcp.git modules/dwcprestamcp
cd modules/dwcprestamcp
composer install --no-dev   # instala el SDK de MCP dentro de vendor/
```

> **ZIP para comercios (sin Composer):** si prefieres instalar por
> *Módulos → Subir un módulo*, usa un paquete de release que ya incluya la
> carpeta `vendor/` (ver `CONTRIBUTING.md`). Sin `vendor/autoload.php` el
> endpoint devuelve un error 500 pidiendo ejecutar `composer install`.

### 2.2. Instalar el módulo en PrestaShop

- **Back office:** *Módulos → Gestor de módulos*, busca "DWC PrestaShop MCP" e
  instálalo.
- **CLI (opcional):**

  ```bash
  php bin/console prestashop:module install dwcprestamcp
  ```

Al instalarse, el módulo **genera automáticamente un token de acceso** aleatorio
(32 bytes → 64 caracteres hex) y lo guarda en la clave de configuración
`DWCPRESTAMCP_TOKEN`.

---

## 3. Página de configuración

Abre la configuración del módulo (*Gestor de módulos → DWC PrestaShop MCP →
Configurar*). Verás tres campos de solo lectura, cada uno con un botón
**Copiar** que lo copia entero al portapapeles:

1. **MCP endpoint URL** — la URL que debes dar al cliente de IA:

   ```
   https://TU-TIENDA.tld/modules/dwcprestamcp/mcp.php
   ```

   Es el **archivo físico `mcp.php`**, que trae su propio `.htaccess` (ver
   §6). Es el endpoint recomendado.

2. **Access token (Bearer)** — el token secreto. Cualquiera que lo tenga puede
   llamar a las herramientas de tu tienda. **No lo compartas.**

3. **Client configuration (example)** — un JSON listo para pegar en tu cliente
   MCP, ya con tu endpoint y tu token:

   ```json
   {
       "mcpServers": {
           "prestashop-dwc": {
               "url": "https://TU-TIENDA.tld/modules/dwcprestamcp/mcp.php",
               "headers": {
                   "Authorization": "Bearer TU_TOKEN"
               }
           }
       }
   }
   ```

Debajo hay dos apartados más:

- **Conectar con OAuth** — la lista de **aplicaciones conectadas** (Claude.ai,
  ChatGPT…) con su última autorización y un botón **Revocar** para cada una.
- **Clientes sin cabeceras personalizadas** — el botón **Activar token en la
  URL** (desactivado por defecto); al activarlo aparece la URL con el token.

### Regenerar el token

En la misma página, el botón **Regenerar token** crea uno nuevo. **El token
anterior deja de funcionar de inmediato**, así que después tendrás que
actualizarlo en los clientes que lo usan (cabecera o URL). Si existen
aplicaciones conectadas por **OAuth**, puedes dejar marcada la casilla
**Revocar también todas las conexiones OAuth activas** para desconectarlas en
el mismo paso, o revocarlas individualmente con **Revocar**. Úsalo si el token
se ha filtrado o de forma periódica por higiene de seguridad.

### 3.1. Permisos y privacidad (interruptores de herramientas)

Por principio de mínimo privilegio, al instalar o actualizar a la versión
**2.16.0** solo quedan expuestas las **17 herramientas base de solo lectura del
catálogo**. En la pestaña **Permisos y privacidad** dispones de **6 interruptores**
(todos **desactivados por defecto**):

| Bloque | Clave de configuración | Tipo | Qué habilita |
|---|---|---|---|
| **Clientes y datos personales (RGPD)** | `DWCPRESTAMCP_PRIV_CUSTOMERS` | Privada | `dwc_get_customers`, `dwc_get_abandoned_carts` |
| **Pedidos, facturación y precios de coste** | `DWCPRESTAMCP_PRIV_SALES` | Privada | `dwc_get_orders_by_status`, `dwc_get_sales_by_date_range`, `dwc_get_top_selling_products` + `wholesale_price` y `supplier` en `dwc_get_product_details` |
| **Sistema, módulos e informes internos** | `DWCPRESTAMCP_PRIV_SYSTEM` | Privada | `dwc_list_modules`, `dwc_get_module_info`, `dwc_get_module_config`, `dwc_get_seo_report`, `dwc_get_geoip_security_report` + versiones PHP/PS en `dwc_get_store_info` |
| **Contenido de catálogo, SEO y clasificación** | `DWCPRESTAMCP_WRITE_CONTENT` | Escritura | `dwc_update_product_description`, `dwc_update_product_meta`, `dwc_update_product_images`, `dwc_update_product_tags`, `dwc_update_product_categories`, `dwc_set_product_brand`, `dwc_update_product_features` |
| **Precios, stock, combinaciones, descuentos y masivos** | `DWCPRESTAMCP_WRITE_CATALOG` | Escritura | `dwc_update_product`, combinaciones, descuentos, `dwc_bulk_update_prices`, `dwc_bulk_set_products_active` |
| **Configuración de módulos instalados** | `DWCPRESTAMCP_WRITE_MODULES` | Escritura | `dwc_update_module_config` |

Las herramientas cuyo interruptor esté desactivado **no aparecen en `tools/list`
ni pueden invocarse por `tools/call`**. Tras guardar cambios, reconecta o
actualiza la lista de herramientas en tu cliente de IA.

---

## 4. Conectar un cliente de IA

### 4.1. Remoto (HTTP) — Claude, ChatGPT, etc.

Usa el snippet JSON de la página de configuración (§3). El cliente enviará en
cada petición la cabecera:

```
Authorization: Bearer TU_TOKEN
```

### 4.1.1. Con OAuth — Claude.ai, ChatGPT y otros (recomendado)

Los clientes que añaden conectores desde su web o app (Claude.ai, ChatGPT…)
suelen pedir **OAuth**. El módulo incluye su propio servidor OAuth:

1. En el cliente, añade un conector o complemento con la **URL del endpoint**
   (`https://tu-tienda/modules/dwcprestamcp/mcp.php`) y elige autenticación
   **OAuth**. No hace falta rellenar client ID ni secreto: el cliente se
   registra solo, con **CIMD** (documento de metadatos del cliente, el que
   prefiere ChatGPT) o con **registro dinámico (DCR)**; el módulo admite ambos.
   En ChatGPT hay que activar antes el **Modo desarrollador**
   (*Ajustes → Seguridad e inicio de sesión*).
2. Se abre una página de tu tienda, «Conectar … con …». Pega ahí el
   **token de acceso** de la página de configuración del módulo y pulsa
   **Permitir acceso**.
3. Listo: el cliente recibe un token propio que caduca y se renueva solo.

En la página de configuración verás las **aplicaciones conectadas** y podrás
**revocar** cualquiera. Regenerar el token del módulo no desconecta las apps
OAuth; para eso usa «Revocar».

Si la tienda está instalada en la raíz del dominio con Apache, el módulo añade
unas reglas al `.htaccess` raíz (fuera del bloque de PrestaShop) para servir
los documentos de descubrimiento en `/.well-known/`. En Nginx habría que añadir
esas rutas a mano apuntando a `modules/dwcprestamcp/oauth.php/<documento>`.

### 4.1.2. Token en la URL (alternativa sin OAuth)

Para clientes que no pueden enviar la cabecera `Authorization` ni usar OAuth:

1. En la página de configuración del módulo pulsa **Activar token en la URL**
   (desactivado por defecto).
2. Copia la **URL del endpoint con token** que aparece
   (`https://tu-tienda/modules/dwcprestamcp/mcp.php?key=TU_TOKEN`).
3. En ChatGPT, crea el complemento con esa URL y autenticación
   **Sin autenticación**.

El token queda en la URL y puede aparecer en los logs del servidor: mantén la
opción desactivada si no la necesitas y regenera el token si la URL se expone.

### 4.2. Local (STDIO) — Claude Desktop en la misma máquina

Si el cliente corre en el **mismo servidor** que la tienda, puedes lanzar el
servidor por STDIO sin exponer HTTP:

```json
{
    "mcpServers": {
        "prestashop-dwc-local": {
            "command": "php",
            "args": ["/ruta/absoluta/modules/dwcprestamcp/bin/mcp-stdio.php"]
        }
    }
}
```

El script `bin/mcp-stdio.php` arranca PrestaShop (lee `app/config/parameters.php`
y `config/config.inc.php`) para que las herramientas tengan contexto real de la
tienda, y sirve el protocolo MCP por entrada/salida estándar.

---

## 5. Verificar que funciona

1. Guarda la configuración en tu cliente MCP.
2. Reinicia/reconecta el cliente para que descubra las herramientas.
3. Ejecuta la herramienta de solo lectura **`dwc_get_store_info`**. Debe
   devolver algo como:

   ```json
   {
       "shop_name": "My Shop",
       "default_language": "es",
       "default_currency": "EUR",
       "languages": "es, en"
   }
   ```

   *(Los campos `prestashop_version` y `php_version` solo se muestran si está
   activado el interruptor **Sistema, módulos e informes internos**.)*

Si ves esos datos, el endpoint, el token y las herramientas están operativos.

---

## 6. Seguridad

- **Interruptores de mínimo privilegio.** Solo las 17 consultas públicas de
  catálogo están activas por defecto. Las consultas privadas (clientes/RGPD,
  ventas/costes, sistema/módulos) y todas las herramientas de escritura están
  desactivadas hasta que el administrador las habilite en **Permisos y privacidad**.
- **Bloqueo automático si el módulo está desactivado.** Si desactivas
  `dwcprestamcp` en el Back Office, `mcp.php`, `oauth.php`, el front controller
  y `bin/mcp-stdio.php` rechazan inmediatamente las peticiones (`503 Service Unavailable`).
- **Token Bearer.** Toda petición debe llevar `Authorization: Bearer <token>`.
  El módulo compara con `hash_equals()` (comparación en tiempo constante). Sin
  token válido responde **401 Unauthorized**.
- **OAuth 2.1 endurecido.** Cada aplicación se autoriza pegando el token del
  módulo en una página de la tienda protegida contra CSRF (HMAC-SHA256) y
  bloqueo temporal tras 5 intentos fallidos por IP en 15 minutos (`429`).
  Código de un solo uso con PKCE S256, tokens de acceso de 1 hora y de
  renovación de 90 días que rotan en cada uso, guardados solo como hash SHA-256.
  El endpoint `/register` limita a 30 registros dinámicos por hora y las
  descargas CIMD fijan IPv4 pública (en cURL y en streams SSL) contra SSRF.
- **Saneamiento HTML/XSS y aislamiento de módulos.** `dwc_update_product_description`
  valida con `Validate::isCleanHtml()` y purifica con `Tools::purifyHTML()`.
  `dwc_update_module_config` exige vista previa previa, bloquea pasarelas de
  pago, secretos y ajustes del core, y valida que cada clave pertenezca
  estrictamente al prefijo del módulo objetivo.
- **Aislamiento multitienda y permisos de Back Office.** Las operaciones
  respetan el `id_shop` de la conexión y el panel de configuración exige
  permiso `configure` del empleado.
- **Token en la URL** (`?key=`): desactivado por defecto.
- **HTTPS siempre en producción.** El token viaja en claro dentro de la
  cabecera.
- **Protección anti DNS-rebinding.** El endpoint solo acepta peticiones cuyo
  `Host` esté en la lista blanca, construida a partir de:
  `localhost`, `127.0.0.1`, `[::1]`, y los dominios de la tienda
  (`PS_SHOP_DOMAIN`, `PS_SHOP_DOMAIN_SSL` y el host actual). Si accedes por un
  dominio no configurado en PrestaShop, la petición se rechaza.
- **CORS** activo mediante middleware.
- **`.htaccess` propio del módulo.** Bloquea por defecto todos los `.php` de la
  carpeta y **solo** deja accesibles `mcp.php` y `oauth.php`. No toca el
  ModSecurity/WAF del hosting: muchos hostings devuelven error 500 en toda la
  carpeta si un `.htaccess` intenta desactivarlo. Si el WAF bloquea el endpoint,
  pide al hosting que excluya `modules/dwcprestamcp/mcp.php` y `oauth.php`.
- **`.htaccess` raíz.** Si la tienda está en la raíz del dominio, el módulo
  añade al principio unas reglas marcadas con `~~dwcprestamcp-oauth~~` que
  sirven `/.well-known/` (descubrimiento OAuth). PrestaShop las conserva al
  regenerar el archivo y se quitan al desinstalar el módulo.

---

## 7. Resolución de problemas

| Síntoma | Causa probable | Solución |
|---|---|---|
| **No aparecen herramientas privadas o de escritura en el cliente de IA** | Los 6 interruptores vienen desactivados por defecto | Activa los bloques deseados en *Permisos y privacidad*, guarda y reconecta/refresca el cliente de IA |
| **503 Service Unavailable** | El módulo `dwcprestamcp` está desactivado | Actívalo desde *Módulos → Gestor de módulos* |
| **401 Unauthorized** | Token ausente, mal copiado o regenerado | Copia de nuevo el token desde la página de configuración; revisa la cabecera `Authorization: Bearer ...` |
| **Error 500 "MCP dependencies are not installed"** | Falta `vendor/autoload.php` | Ejecuta `composer install --no-dev` dentro de `modules/dwcprestamcp`, o instala el ZIP con `vendor/` incluido |
| **Error 500 en todo lo que hay bajo `modules/dwcprestamcp/`** (incluso `logo.png`) | El hosting rechaza alguna orden del `.htaccess` del módulo | Actualiza a 2.13.1 o posterior; si sigue, mira el `error.log` de Apache, que indica la línea rechazada |
| **El endpoint no responde / lo bloquea el WAF** | Regla ModSecurity/WAF del hosting | Usa el endpoint físico `.../mcp.php` (no la URL amigable): trae el `.htaccess` que lo exime del WAF |
| **ChatGPT/Claude.ai no abren la página de autorización** | No encuentran el descubrimiento OAuth | Comprueba que se ejecutó la actualización a 2.12.0 y que abre `https://TU-TIENDA.tld/modules/dwcprestamcp/.well-known/openid-configuration`. En Nginx, añade las rutas `/.well-known/` hacia `modules/dwcprestamcp/oauth.php/<documento>` |
| **«Aplicación desconocida»** en la página de autorización | El conector se registró antes de reinstalar el módulo | Borra el conector en el cliente de IA y vuelve a añadirlo |
| **«La clave de acceso no es correcta»** | Token mal copiado o regenerado | Copia el token actual de la página de configuración |
| **Una app OAuth deja de funcionar** | Revocada o más de 90 días sin uso | Vuelve a conectarla desde el cliente de IA |
| **Host rechazado** | Accedes por un dominio no listado | Añade el dominio en *Parámetros de la tienda → Tráfico y SEO* (o accede por el dominio principal de la tienda) |
| **Host duplicado (`shop.tld, shop.tld`)** | Proxy/SAPI que duplica la cabecera `Host` | El handler ya la normaliza automáticamente; si persiste, revisa el proxy inverso |

> **Endpoint físico vs. URL amigable.** El módulo también responde en
> `/module/dwcprestamcp/mcp` (front controller), pero el recomendado es el
> archivo físico `/modules/dwcprestamcp/mcp.php` por el `.htaccess` propio.

---

## 8. Herramientas incluidas

| Categoría | Herramienta | Tipo | Qué hace |
|---|---|---|---|
| Tienda | `dwc_get_store_info` | solo lectura | Datos básicos de la tienda: nombre, versión de PrestaShop/PHP, idioma y moneda por defecto e idiomas activos. |
| Productos | `dwc_get_low_stock_products` | solo lectura | Productos con stock igual o por debajo de un umbral. |
| Productos | `dwc_search_products` | solo lectura | Busca productos por nombre o referencia; precio, stock y si está activo. |
| Productos | `dwc_filter_products` | solo lectura | Productos por texto, categoría, marca, activos/desactivados, rango de precio y stock; con orden y paginación. |
| Productos | `dwc_get_product_stock` | solo lectura | Stock de un producto, desglosado por combinación (talla, color…). |
| Productos | `dwc_get_product_details` | solo lectura | Ficha completa: categorías, marca, proveedor, precios con y sin IVA, EAN, imágenes, combinaciones, características y etiquetas. |
| Productos | `dwc_get_low_stock_combinations` | solo lectura | Combinaciones de productos activos con stock igual o por debajo de un umbral. |
| Productos | `dwc_get_unsold_products` | solo lectura | Productos activos con stock y sin ventas en los últimos N días (stock parado). |
| Productos | `dwc_get_unavailable_products` | solo lectura | Productos desactivados, o activos con stock 0 (e indica si admiten pedidos sin stock). |
| Productos | `dwc_get_products_with_catalog_issues` | solo lectura | Productos sin imagen, sin categoría (solo Inicio o ninguna) o sin EAN. |
| Productos | `dwc_get_product_discounts` | solo lectura | Descuentos (precios específicos): reducción, fechas y restricciones; vigentes, programados o todos. |
| Productos | `dwc_list_categories` | solo lectura | Categorías (o las que contengan un texto) con su categoría padre y número de productos. |
| Productos | `dwc_list_brands` | solo lectura | Marcas (fabricantes) con su número de productos. |
| Productos | `dwc_list_attributes` | solo lectura | Grupos de atributos de las combinaciones (talla, color…) con sus valores e IDs. |
| Productos | `dwc_list_features` | solo lectura | Características con sus valores predefinidos e IDs. |
| Productos | `dwc_get_products_missing_content` | solo lectura | Productos con la descripción corta/larga o el meta título/descripción vacíos o demasiado cortos. |
| Productos | `dwc_get_product_content` | solo lectura | Descripciones y meta SEO de un producto, con su longitud, en el idioma por defecto o en otro. |
| Productos | `dwc_update_product` | **escritura** | Actualiza precio, precio de coste, regla de IVA, activo, nombre, referencia, EAN/UPC/ISBN/MPN, peso y medidas, visibilidad, disponible para pedido, mostrar precio, cantidad mínima, estado, comportamiento sin stock, URL amigable, textos de disponibilidad, `on_sale` y stock. Solo cambia los campos enviados; nombre, URL y textos de disponibilidad, en el idioma por defecto o en otro (`language`, código ISO). |
| Productos | `dwc_update_combination` | **escritura** | Edita una combinación: suplemento de precio, referencia, EAN-13, peso y combinación por defecto. |
| Productos | `dwc_create_combination` | **escritura** | Crea una combinación con un valor de cada atributo, con suplemento de precio, referencia, EAN, peso y stock inicial. |
| Productos | `dwc_update_combination_stock` | **escritura** | Cambia el stock de una combinación (talla, color…); el total del producto se recalcula. |
| Productos | `dwc_bulk_update_prices` | **escritura** | Sube o baja precios de una categoría y/o marca en % o importe. Primero devuelve una vista previa; solo aplica con `confirm=true`. |
| Productos | `dwc_bulk_set_products_active` | **escritura** | Activa o desactiva muchos productos (por IDs y/o categoría, marca, solo sin stock). Primero devuelve una vista previa; solo aplica con `confirm=true`. |
| Productos | `dwc_create_product_discount` | **escritura** | Crea un descuento (porcentaje o importe), opcionalmente entre dos fechas. |
| Productos | `dwc_update_product_discount` | **escritura** | Cambia un descuento existente: reducción, fechas y cantidad mínima (no los de reglas de precios del catálogo). |
| Productos | `dwc_delete_product_discount` | **escritura** | Elimina un descuento (no los de reglas de precios del catálogo). |
| Productos | `dwc_update_product_categories` | **escritura** | Añade o quita categorías de un producto y cambia su categoría principal. |
| Productos | `dwc_set_product_brand` | **escritura** | Asigna o quita la marca de un producto. |
| Productos | `dwc_update_product_features` | **escritura** | Asigna (valor predefinido o texto personalizado) o quita características de un producto; el resto se conserva. |
| Productos | `dwc_update_product_images` | **escritura** | Textos alternativos de las imágenes en un idioma (también rellenar todos los que falten) y la imagen de portada. |
| Productos | `dwc_update_product_tags` | **escritura** | Añade, quita o sustituye las etiquetas de un producto en un idioma. |
| Productos | `dwc_update_product_description` | **escritura** | Actualiza la descripción corta y/o larga, en el idioma por defecto o en otro (`language`, código ISO). |
| Productos | `dwc_update_product_meta` | **escritura** | Actualiza el meta título y/o la meta descripción, en el idioma por defecto o en otro (`language`, código ISO). |
| Pedidos y ventas | `dwc_get_orders_by_status` | solo lectura | Pedidos recientes, opcionalmente filtrados por estado. |
| Pedidos y ventas | `dwc_get_sales_by_date_range` | solo lectura | Facturación, número de pedidos y ticket medio de un periodo. |
| Pedidos y ventas | `dwc_get_top_selling_products` | solo lectura | Productos más vendidos (por unidades) en un periodo. |
| Pedidos y ventas | `dwc_get_abandoned_carts` | solo lectura | Carritos con productos que no llegaron a pedido, en los últimos N días. |
| Clientes | `dwc_get_customers` | solo lectura (privada) | Busca clientes por email o lista los más recientes. Requiere interruptor *Clientes y datos personales*. |
| Sistema e informes | `dwc_get_seo_report` | solo lectura (privada) | Informe SEO de `dwcseo` (salud de catálogo, oportunidades, métricas en caché de Search Console y GA4). Requiere interruptor *Sistema, módulos e informes internos*. |
| Sistema e informes | `dwc_get_geoip_security_report` | solo lectura (privada) | Configuración y estadísticas de tráfico de `dwcgeoipsecurity` (países, bots, eventos recientes, sin IPs ni secretos). Requiere interruptor *Sistema, módulos e informes internos*. |
| Sistema e informes | `dwc_list_modules` | solo lectura (privada) | Lista los módulos instalados en la tienda actual con versión y estado. Requiere interruptor *Sistema, módulos e informes internos*. |
| Sistema e informes | `dwc_get_module_info` | solo lectura (privada) | Metadatos, compatibilidad y hooks registrados de un módulo instalado. Requiere interruptor *Sistema, módulos e informes internos*. |
| Sistema e informes | `dwc_get_module_config` | solo lectura (privada) | Claves no sensibles de `ps_configuration` de un módulo (redacta secretos y bloquea pasarelas). Requiere interruptor *Sistema, módulos e informes internos*. |
| Sistema e informes | `dwc_update_module_config` | **escritura** | Actualiza claves existentes no sensibles del prefijo de un módulo (vista previa previa; aplica solo con `confirm=true`). Requiere interruptor *Configuración de módulos instalados*. |

Las herramientas de **escritura** y las **consultas privadas** vienen desactivadas por defecto (ver §3.1). Las herramientas de escritura modifican datos reales de la tienda; el asistente debe pedir confirmación antes de usarlas.

> El uso de cada herramienta, con frases de ejemplo, se explica en la pestaña
> **Manual** de la página de configuración del módulo.

---

*Documento generado para el módulo `dwcprestamcp`. Mantener sincronizado con el
código (`dwcprestamcp.php`, `src/Http/McpHttpHandler.php`, `src/Tools/`).*
