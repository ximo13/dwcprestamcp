{*
 * DWC PrestaShop MCP - in-module manual (Manual tab).
 *
 * Documentación estática dentro de la página de configuración del módulo,
 * organizada como índice a la izquierda + secciones a la derecha. Cada
 * herramienta habilitada añade una nueva sección con ejemplos.
 *
 * Envuelto en {literal} para que las llaves { } del JSON/código no las parsee
 * Smarty. Mantener sincronizado con docs/manual-configuracion-mcp.md.
 *
 * @license MIT
 *}
{literal}
<style>
    .dwc-manual { display: flex; gap: 20px; }
    .dwc-manual .dwc-toc {
        flex: 0 0 240px; position: sticky; top: 10px; align-self: flex-start;
        max-height: calc(100vh - 40px); overflow-y: auto;
        background: #fafafa; border: 1px solid #e0e0e0; border-radius: 4px;
        padding: 14px 10px; font-size: 13px;
    }
    .dwc-manual .dwc-toc h5 {
        margin: 0 0 10px 0; padding-bottom: 6px; font-weight: bold;
        border-bottom: 1px solid #e0e0e0; text-transform: uppercase; font-size: 11px; color: #666;
    }
    .dwc-manual .dwc-toc ol { list-style: none; padding-left: 0; margin: 0; }
    .dwc-manual .dwc-toc ol li { margin: 4px 0; }
    .dwc-manual .dwc-toc ol li a { color: #25b9d7; text-decoration: none; display: block; padding: 4px 6px; border-radius: 3px; }
    .dwc-manual .dwc-toc ol li a:hover { background: #eaf7fa; }
    .dwc-manual .dwc-toc .dwc-toc-sub { padding-left: 14px; font-size: 12px; }
    .dwc-manual .dwc-toc .dwc-toc-sub a { color: #666; }
    .dwc-manual .dwc-toc-badge {
        display: inline-block; font-size: 10px; padding: 1px 5px; border-radius: 3px;
        color: #fff; margin-left: 4px; vertical-align: middle;
    }
    .dwc-manual .dwc-toc-badge.read { background: #5cb85c; }
    .dwc-manual .dwc-toc-badge.write { background: #f0ad4e; color: #333; }
    .dwc-manual .dwc-toc-badge.delete { background: #d9534f; }

    .dwc-manual .dwc-content { flex: 1 1 auto; max-width: 900px; }
    .dwc-manual .dwc-section {
        padding-top: 15px; margin-bottom: 30px;
        border-bottom: 1px dashed #e0e0e0; padding-bottom: 20px;
    }
    .dwc-manual .dwc-section:last-child { border-bottom: none; }
    .dwc-manual h4 { margin-top: 5px; padding-bottom: 6px; border-bottom: 1px solid #e0e0e0; }
    .dwc-manual h5 { margin-top: 18px; font-weight: bold; }
    .dwc-manual pre {
        background: #f7f7f9; border: 1px solid #e1e1e8; border-radius: 4px;
        padding: 10px; white-space: pre; overflow-x: auto;
    }
    .dwc-manual code { color: #c7254e; background: #f9f2f4; padding: 1px 4px; border-radius: 3px; }
    .dwc-manual pre code { color: inherit; background: none; padding: 0; }
    .dwc-manual .label-write { background-color: #f0ad4e; color: #333; }
    .dwc-manual .label-read { background-color: #5cb85c; }
    .dwc-manual .label-delete { background-color: #d9534f; }
    .dwc-manual .dwc-example {
        background: #f0f8ff; border-left: 4px solid #25b9d7;
        padding: 10px 14px; margin: 12px 0; border-radius: 0 4px 4px 0;
    }
    .dwc-manual .dwc-example p:last-child { margin-bottom: 0; }
</style>

<div class="dwc-manual">

    <!-- ==================== ÍNDICE ==================== -->
    <nav class="dwc-toc">
        <h5>Índice</h5>
        <ol>
            <li><a href="#dwc-sec-intro">Introducción</a></li>
            <li>
                <a href="#dwc-sec-config">1. Configuración del MCP</a>
                <ol class="dwc-toc-sub">
                    <li><a href="#dwc-sec-config-req">1.1 Requisitos</a></li>
                    <li><a href="#dwc-sec-config-install">1.2 Instalación</a></li>
                    <li><a href="#dwc-sec-config-page">1.3 Página de configuración</a></li>
                    <li><a href="#dwc-sec-config-permissions">1.4 Permisos y privacidad (interruptores)</a></li>
                    <li><a href="#dwc-sec-config-client">1.5 Conectar un cliente de IA</a></li>
                    <li><a href="#dwc-sec-config-verify">1.6 Verificar que funciona</a></li>
                    <li><a href="#dwc-sec-config-security">1.7 Seguridad</a></li>
                    <li><a href="#dwc-sec-config-troubleshoot">1.8 Resolución de problemas</a></li>
                </ol>
            </li>
            <li>
                <a href="#dwc-sec-tools">2. Qué le puedes pedir al asistente</a>
                <ol class="dwc-toc-sub">
                    <li><a href="#dwc-cat-tienda"><strong>Tienda</strong></a>
                        <ol class="dwc-toc-sub">
                            <li><a href="#dwc-tool-store-info">Ver los datos de la tienda <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-seo-report">Ver el informe SEO (DWC SEO) <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-geoip-report">Ver el informe de seguridad GeoIP <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-list-modules">Ver módulos instalados <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-module-info">Ver detalles y hooks de un módulo <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-module-config">Ver configuración de un módulo <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-update-module-config">Configurar un módulo <span class="dwc-toc-badge write">modifica</span></a></li>
                        </ol>
                    </li>
                    <li><a href="#dwc-cat-productos"><strong>Productos</strong></a>
                        <ol class="dwc-toc-sub">
                            <li><a href="#dwc-tool-low-stock">Ver productos con stock bajo <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-search-products">Buscar un producto <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-filter-products">Filtrar productos <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-product-stock">Ver el stock de un producto <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-product-details">Ver la ficha completa de un producto <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-low-stock-combinations">Ver combinaciones que se agotan <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-unsold-products">Ver productos que no se venden <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-unavailable-products">Ver productos no disponibles <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-catalog-issues">Detectar productos sin imagen, sin categoría o sin EAN <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-product-discounts">Ver descuentos de productos <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-list-categories">Ver las categorías <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-list-brands">Ver las marcas <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-list-features">Ver las características <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-list-attributes">Ver los atributos de las combinaciones <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-update-product">Actualizar un producto <span class="dwc-toc-badge write">modifica</span></a></li>
                            <li><a href="#dwc-tool-update-combination-stock">Actualizar el stock de una combinación <span class="dwc-toc-badge write">modifica</span></a></li>
                            <li><a href="#dwc-tool-update-combination">Editar una combinación <span class="dwc-toc-badge write">modifica</span></a></li>
                            <li><a href="#dwc-tool-create-combination">Crear una combinación <span class="dwc-toc-badge write">modifica</span></a></li>
                            <li><a href="#dwc-tool-bulk-set-active">Activar o desactivar productos en bloque <span class="dwc-toc-badge write">modifica</span></a></li>
                            <li><a href="#dwc-tool-bulk-update-prices">Cambiar precios en bloque <span class="dwc-toc-badge write">modifica</span></a></li>
                            <li><a href="#dwc-tool-create-discount">Crear un descuento <span class="dwc-toc-badge write">modifica</span></a></li>
                            <li><a href="#dwc-tool-update-discount">Cambiar un descuento <span class="dwc-toc-badge write">modifica</span></a></li>
                            <li><a href="#dwc-tool-delete-discount">Quitar un descuento <span class="dwc-toc-badge write">modifica</span></a></li>
                            <li><a href="#dwc-tool-update-categories">Cambiar las categorías de un producto <span class="dwc-toc-badge write">modifica</span></a></li>
                            <li><a href="#dwc-tool-set-brand">Cambiar la marca de un producto <span class="dwc-toc-badge write">modifica</span></a></li>
                            <li><a href="#dwc-tool-update-features">Cambiar las características de un producto <span class="dwc-toc-badge write">modifica</span></a></li>
                            <li><a href="#dwc-tool-update-images">Textos alternativos y portada de las imágenes <span class="dwc-toc-badge write">modifica</span></a></li>
                            <li><a href="#dwc-tool-update-tags">Cambiar las etiquetas de un producto <span class="dwc-toc-badge write">modifica</span></a></li>
                            <li><a href="#dwc-tool-missing-content">Detectar productos con descripciones incompletas <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-product-content">Ver las descripciones de un producto <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-update-description">Mejorar la descripción de un producto <span class="dwc-toc-badge write">modifica</span></a></li>
                            <li><a href="#dwc-tool-update-meta">Mejorar el SEO (meta) de un producto <span class="dwc-toc-badge write">modifica</span></a></li>
                        </ol>
                    </li>
                    <li><a href="#dwc-cat-pedidos"><strong>Pedidos y ventas</strong></a>
                        <ol class="dwc-toc-sub">
                            <li><a href="#dwc-tool-orders-by-status">Ver pedidos por estado <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-sales-range">Ver ventas por fechas <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-top-selling">Ver los más vendidos <span class="dwc-toc-badge read">consulta</span></a></li>
                            <li><a href="#dwc-tool-abandoned-carts">Ver carritos abandonados <span class="dwc-toc-badge read">consulta</span></a></li>
                        </ol>
                    </li>
                    <li><a href="#dwc-cat-clientes"><strong>Clientes</strong></a>
                        <ol class="dwc-toc-sub">
                            <li><a href="#dwc-tool-customers">Buscar o listar clientes <span class="dwc-toc-badge read">consulta</span></a></li>
                        </ol>
                    </li>
                </ol>
            </li>
            <!-- Nuevas secciones se añaden aquí conforme se habiliten funcionalidades. -->
        </ol>
    </nav>

    <!-- ==================== CONTENIDO ==================== -->
    <div class="dwc-content">

        <!-- ---------- Introducción ---------- -->
        <section class="dwc-section" id="dwc-sec-intro">
            <h4>Introducción</h4>
            <p class="text-muted">
                Servidor MCP autónomo dentro de PrestaShop. Expone la tienda a un cliente
                de IA (Claude, ChatGPT, Gemini, MCP Inspector) mediante su propio endpoint
                HTTP autenticado por token. No depende de <code>ps_mcp_server</code>.
            </p>
            <p><strong>Módulo:</strong> dwcprestamcp &middot; <strong>Versión:</strong> 2.16.0 &middot; <strong>Licencia:</strong> MIT</p>
            <p>
                Este manual está pensado para crecer: primero la configuración, después una
                sección por cada herramienta con <strong>ejemplos de uso</strong>. Cuando
                habilitemos una nueva función, se añadirá aquí con su ejemplo.
            </p>
        </section>

        <!-- ==================== 1. CONFIGURACIÓN ==================== -->
        <section class="dwc-section" id="dwc-sec-config">
            <h4>1. Configuración del MCP</h4>

            <!-- 1.1 -->
            <div id="dwc-sec-config-req">
                <h5>1.1 Requisitos</h5>
                <table class="table table-bordered">
                    <tbody>
                        <tr><td><strong>PrestaShop</strong></td><td>8.2+ o 9.x</td></tr>
                        <tr><td><strong>PHP</strong></td><td>8.1+</td></tr>
                        <tr><td><strong>Composer</strong></td><td>Para instalar el SDK de MCP en <code>vendor/</code> (o usar un ZIP que ya lo incluya)</td></tr>
                        <tr><td><strong>HTTPS</strong></td><td>Obligatorio en producción (el token viaja en cada petición)</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- 1.2 -->
            <div id="dwc-sec-config-install">
                <h5>1.2 Instalación</h5>
                <p><strong>a) Colocar el módulo y sus dependencias.</strong> Desde la raíz de la tienda:</p>
                <pre><code>git clone https://github.com/ximo13/dwcprestamcp.git modules/dwcprestamcp
cd modules/dwcprestamcp
composer install --no-dev</code></pre>
                <div class="alert alert-info">
                    <strong>ZIP para comercios (sin Composer):</strong> si prefieres instalar por
                    <em>Módulos &rarr; Subir un módulo</em>, usa un paquete de release que ya incluya
                    la carpeta <code>vendor/</code>. Sin <code>vendor/autoload.php</code> el endpoint
                    devuelve un error 500 pidiendo ejecutar <code>composer install</code>.
                </div>
                <p><strong>b) Instalar el módulo en PrestaShop.</strong></p>
                <ul>
                    <li><strong>Back office:</strong> <em>Módulos &rarr; Gestor de módulos</em>, busca "DWC PrestaShop MCP" e instálalo.</li>
                    <li><strong>CLI:</strong> <code>php bin/console prestashop:module install dwcprestamcp</code></li>
                </ul>
                <p>
                    Al instalarse, el módulo <strong>genera automáticamente un token de acceso</strong>
                    aleatorio (32 bytes &rarr; 64 caracteres hex) y lo guarda en la clave de
                    configuración <code>DWCPRESTAMCP_TOKEN</code>.
                </p>
            </div>

            <!-- 1.3 -->
            <div id="dwc-sec-config-page">
                <h5>1.3 Página de configuración</h5>
                <p>En la pestaña <strong>Configuración</strong> tienes tres campos de solo lectura. Cada uno tiene un botón <strong>Copiar</strong> que lo copia entero al portapapeles, así no se queda nada fuera:</p>
                <ol>
                    <li><strong>MCP endpoint URL</strong> &mdash; la URL que debes dar al cliente de IA: <code>https://TU-TIENDA.tld/modules/dwcprestamcp/mcp.php</code></li>
                    <li><strong>Access token (Bearer)</strong> &mdash; el token secreto. <strong>No lo compartas.</strong></li>
                    <li><strong>Client configuration (example)</strong> &mdash; JSON listo para pegar en tu cliente MCP.</li>
                </ol>
                <p>Debajo hay dos apartados más:</p>
                <ul>
                    <li><strong>Conectar con OAuth</strong> &mdash; la lista de <strong>aplicaciones conectadas</strong> (Claude.ai, ChatGPT…) con la fecha de su última autorización y un botón <strong>Revocar</strong> para desconectar cada una.</li>
                    <li><strong>Clientes sin cabeceras personalizadas</strong> &mdash; el botón <strong>Activar token en la URL</strong> (desactivado por defecto). Al activarlo aparece la URL con el token ya incluida.</li>
                </ul>
                <p>
                    El botón <strong>Regenerar token</strong> crea uno nuevo y el anterior
                    deja de funcionar de inmediato: úsalo si el token se ha filtrado o de forma
                    periódica por higiene de seguridad. Los clientes configurados con el token
                    (cabecera o URL) tendrán que actualizarlo; si hay aplicaciones conectadas por
                    OAuth, puedes marcar la casilla <strong>Revocar también todas las conexiones OAuth activas</strong>
                    para desconectarlas en el mismo paso (o usar <strong>Revocar</strong> una a una).
                </p>
            </div>

            <!-- 1.4 -->
            <div id="dwc-sec-config-permissions">
                <h5>1.4 Permisos y privacidad (interruptores)</h5>
                <p>
                    Por seguridad (principio de mínimo privilegio), al instalar o actualizar el módulo
                    <strong>solo quedan activas las 17 herramientas base de solo lectura del catálogo</strong>
                    (búsqueda, filtros, stock, categorías, marcas, atributos, características y auditoría).
                    Tanto las <strong>consultas más privadas</strong> como las <strong>herramientas de modificación</strong>
                    vienen <strong>desactivadas por defecto</strong> y se controlan desde la pestaña
                    <strong>Permisos y privacidad</strong> mediante 6 interruptores independientes:
                </p>
                <table class="table table-bordered">
                    <thead>
                        <tr><th>Bloque</th><th>Tipo</th><th>Qué habilita</th></tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Clientes y datos personales (RGPD)</strong></td>
                            <td><span class="label label-read">privada</span></td>
                            <td>Consultar clientes registrados (nombres, emails, boletín) y carritos abandonados (<code>dwc_get_customers</code>, <code>dwc_get_abandoned_carts</code>).</td>
                        </tr>
                        <tr>
                            <td><strong>Pedidos, facturación y precios de coste</strong></td>
                            <td><span class="label label-read">privada</span></td>
                            <td>Consultar pedidos, ingresos por fechas y más vendidos, además de mostrar el <strong>precio de coste mayorista</strong> y el <strong>proveedor</strong> en la ficha de producto.</td>
                        </tr>
                        <tr>
                            <td><strong>Sistema, módulos e informes internos</strong></td>
                            <td><span class="label label-read">privada</span></td>
                            <td>Listar módulos instalados, hooks, configuración no sensible, informes de <strong>DWC SEO</strong> y <strong>GeoIP Security</strong>, y las versiones exactas de PHP y PrestaShop en <code>dwc_get_store_info</code>.</td>
                        </tr>
                        <tr>
                            <td><strong>Contenido de catálogo, SEO y clasificación</strong></td>
                            <td><span class="label label-write">modifica</span></td>
                            <td>Actualizar descripciones (HTML saneado), metas SEO, textos alt/portada de imágenes, etiquetas, marca, categorías y características.</td>
                        </tr>
                        <tr>
                            <td><strong>Precios, stock, combinaciones, descuentos y masivos</strong></td>
                            <td><span class="label label-write">modifica</span></td>
                            <td>Actualizar productos, stock, combinaciones, descuentos y cambios masivos de precio o estado (con vista previa obligatoria).</td>
                        </tr>
                        <tr>
                            <td><strong>Configuración de módulos instalados</strong></td>
                            <td><span class="label label-write">modifica</span></td>
                            <td>Modificar claves no sensibles de <code>ps_configuration</code> pertenecientes estrictamente al módulo indicado (vista previa obligatoria; pasarelas de pago, secretos y ajustes del core bloqueados).</td>
                        </tr>
                    </tbody>
                </table>
                <div class="alert alert-info">
                    Cuando un interruptor está desactivado, sus herramientas <strong>ni aparecen en la lista de herramientas del cliente de IA ni pueden ejecutarse</strong>. Tras guardar cambios en los permisos, reconecta o actualiza las herramientas en tu cliente de IA para reflejarlos.
                </div>
            </div>

            <!-- 1.5 -->
            <div id="dwc-sec-config-client">
                <h5>1.5 Conectar un cliente de IA</h5>
                <p>Hay tres formas de conectar. Usa la que ofrezca tu cliente de IA:</p>
                <table class="table table-bordered">
                    <thead><tr><th>Forma</th><th>Para qué clientes</th></tr></thead>
                    <tbody>
                        <tr><td><strong>A. OAuth</strong> (recomendada)</td><td>Claude.ai, ChatGPT y cualquier cliente que añada conectores desde su web o app y ofrezca &laquo;OAuth&raquo;.</td></tr>
                        <tr><td><strong>B. Token en la cabecera</strong></td><td>Clientes configurados con JSON: Claude Desktop, Claude Code, Cursor, MCP Inspector…</td></tr>
                        <tr><td><strong>C. Token en la URL</strong></td><td>Plan B para clientes que no permiten ni OAuth ni cabeceras.</td></tr>
                    </tbody>
                </table>

                <p><strong>A. Con OAuth &mdash; Claude.ai, ChatGPT…</strong></p>
                <ol>
                    <li>En el cliente, añade un conector o complemento nuevo con la URL <code>https://TU-TIENDA.tld/modules/dwcprestamcp/mcp.php</code>.</li>
                    <li>En <strong>Autenticación</strong> elige <strong>OAuth</strong>. No rellenes client ID ni secreto: el cliente se registra solo.</li>
                    <li>Se abre una página de tu tienda, &laquo;Conectar &hellip; con &hellip;&raquo;. Pega el <strong>Access token</strong> de la pestaña Configuración y pulsa <strong>Permitir acceso</strong>.</li>
                    <li>Vuelves al cliente ya conectado. La conexión se renueva sola; si no se usa en 90 días habrá que autorizar de nuevo.</li>
                </ol>
                <div class="alert alert-info">
                    <strong>ChatGPT:</strong> primero activa el <strong>Modo desarrollador</strong> en <em>Ajustes &rarr; Seguridad e inicio de sesión</em>; sin él no deja añadir servidores MCP propios. Si en <em>Ajustes avanzados de OAuth</em> pregunta por el método de registro, elige <strong>CIMD</strong> o <strong>registro dinámico (DCR)</strong>: el módulo admite los dos.<br>
                    Ejemplo en ChatGPT (&laquo;Nuevo complemento&raquo;): <strong>Nombre</strong> el de tu tienda, <strong>Conexión: URL del servidor</strong> con la URL de arriba y <strong>Autenticación: OAuth</strong>. Después marca &laquo;Lo entiendo y quiero continuar&raquo; y pulsa <strong>Crear</strong>.
                </div>

                <p><strong>B. Token en la cabecera &mdash; clientes con configuración JSON</strong></p>
                <pre><code>{
    "mcpServers": {
        "prestashop-dwc": {
            "url": "https://TU-TIENDA.tld/modules/dwcprestamcp/mcp.php",
            "headers": {
                "Authorization": "Bearer TU_TOKEN"
            }
        }
    }
}</code></pre>
                <p>El JSON exacto, con tu URL y tu token, está en la pestaña Configuración.</p>

                <p><strong>C. Token en la URL &mdash; clientes sin OAuth ni cabeceras</strong></p>
                <ol>
                    <li>En la pestaña Configuración pulsa <strong>Activar token en la URL</strong>.</li>
                    <li>Copia la <strong>URL del endpoint con token</strong> (<code>&hellip;/mcp.php?key=TU_TOKEN</code>).</li>
                    <li>En el cliente, usa esa URL con autenticación <strong>Sin autenticación</strong>.</li>
                </ol>
                <div class="alert alert-warning">
                    El token queda dentro de la URL y puede acabar en los registros del servidor. Mantén la opción desactivada si no la necesitas y regenera el token si la URL se expone.
                </div>

                <p><strong>Local (STDIO) &mdash; Claude Desktop en la misma máquina.</strong></p>
                <pre><code>{
    "mcpServers": {
        "prestashop-dwc-local": {
            "command": "php",
            "args": ["/ruta/absoluta/modules/dwcprestamcp/bin/mcp-stdio.php"]
        }
    }
}</code></pre>
            </div>

            <!-- 1.6 -->
            <div id="dwc-sec-config-verify">
                <h5>1.6 Verificar que funciona</h5>
                <ol>
                    <li>Guarda la configuración en tu cliente MCP.</li>
                    <li>Reinicia/reconecta el cliente para que descubra las herramientas.</li>
                    <li>Ejecuta <code>dwc_get_store_info</code>. Debe devolver algo como:</li>
                </ol>
                <pre><code>{
    "shop_name": "My Shop",
    "default_language": "es",
    "default_currency": "EUR",
    "languages": "es, en"
}</code></pre>
                <p class="text-muted">Nota: los campos <code>prestashop_version</code> y <code>php_version</code> solo se incluyen si activas el interruptor <em>Sistema, módulos e informes internos</em>.</p>
            </div>

            <!-- 1.7 -->
            <div id="dwc-sec-config-security">
                <h5>1.7 Seguridad</h5>
                <ul>
                    <li><strong>Principio de mínimo privilegio:</strong> las consultas privadas (clientes, ingresos/costes, sistema) y todas las herramientas de modificación vienen desactivadas por defecto en la pestaña <strong>Permisos y privacidad</strong>.</li>
                    <li><strong>Bloqueo si el módulo está desactivado:</strong> si desactivas <code>dwcprestamcp</code> en el Gestor de módulos, tanto <code>mcp.php</code> como <code>oauth.php</code> y STDIO rechazan cualquier petición al instante (HTTP 503).</li>
                    <li><strong>Token Bearer</strong> comparado con <code>hash_equals</code>. Sin token válido &rarr; <strong>401 Unauthorized</strong>.</li>
                    <li><strong>OAuth 2.1 endurecido:</strong> cada aplicación se autoriza con el token del módulo en una página protegida contra CSRF (HMAC-SHA256) y límite de intentos fallidos por IP (5 fallos / 15 min), código de un solo uso con PKCE S256, tokens guardados solo como hash SHA-256, límite de registros dinámicos por hora y fijación de IPv4 contra SSRF.</li>
                    <li><strong>Saneamiento HTML y aislamiento de configuración:</strong> las descripciones se validan con <code>Validate::isCleanHtml()</code> y se purifican con HTMLPurifier; <code>dwc_update_module_config</code> solo permite modificar claves existentes pertenecientes al prefijo del módulo indicado, bloqueando pasarelas de pago, secretos y claves del core.</li>
                    <li><strong>Aislamiento multitienda y permisos de Back Office:</strong> las lecturas y escrituras respetan el <code>id_shop</code> de la conexión, y la configuración del módulo exige permiso de configuración del empleado.</li>
                    <li><strong>Token en la URL:</strong> desactivado por defecto.</li>
                    <li><strong>HTTPS siempre en producción.</strong></li>
                    <li><strong>Anti DNS-rebinding y CORS:</strong> lista blanca de hosts (<code>localhost</code>, <code>127.0.0.1</code>, <code>[::1]</code>, <code>PS_SHOP_DOMAIN</code>, <code>PS_SHOP_DOMAIN_SSL</code>) y cabeceras CORS mediante middleware.</li>
                    <li><strong>.htaccess propio y raíz:</strong> bloquea todos los <code>.php</code> del módulo salvo <code>mcp.php</code> y <code>oauth.php</code>, y añade las reglas <code>~~dwcprestamcp-oauth~~</code> en el <code>.htaccess</code> raíz para <code>/.well-known/</code>.</li>
                </ul>
            </div>

            <!-- 1.8 -->
            <div id="dwc-sec-config-troubleshoot">
                <h5>1.8 Resolución de problemas</h5>
                <table class="table table-bordered">
                    <thead><tr><th>Síntoma</th><th>Causa</th><th>Solución</th></tr></thead>
                    <tbody>
                        <tr><td>No aparecen herramientas de clientes, pedidos, módulos o escritura</td><td>Interruptor desactivado por defecto en <strong>Permisos y privacidad</strong></td><td>Activa los bloques que necesites en <em>Permisos y privacidad</em>, guarda y reconecta o refresca el cliente de IA</td></tr>
                        <tr><td>503 Service Unavailable</td><td>El módulo <code>dwcprestamcp</code> está desactivado en la tienda</td><td>Actívalo desde <em>Módulos &rarr; Gestor de módulos</em></td></tr>
                        <tr><td>401 Unauthorized</td><td>Token mal copiado o regenerado</td><td>Copia de nuevo el token; revisa <code>Authorization: Bearer ...</code></td></tr>
                        <tr><td>500 "MCP dependencies are not installed"</td><td>Falta <code>vendor/autoload.php</code></td><td><code>composer install --no-dev</code> en el módulo</td></tr>
                        <tr><td>Error 500 en todo <code>modules/dwcprestamcp/</code>, incluso <code>logo.png</code></td><td>El hosting rechaza alguna orden del <code>.htaccess</code> del módulo</td><td>Actualiza a 2.13.1 o posterior; si sigue, el <code>error.log</code> de Apache indica la línea</td></tr>
                        <tr><td>El WAF bloquea el endpoint</td><td>Regla ModSecurity del hosting</td><td>Usa el endpoint físico <code>.../mcp.php</code></td></tr>
                        <tr><td>ChatGPT o Claude.ai no abren la página de autorización</td><td>No encuentran el descubrimiento OAuth (<code>/.well-known/</code>)</td><td>Comprueba que la actualización a 2.12.0 se ha ejecutado y que abre <code>https://TU-TIENDA.tld/modules/dwcprestamcp/.well-known/openid-configuration</code>. En Nginx, añade a mano las rutas <code>/.well-known/</code> hacia <code>modules/dwcprestamcp/oauth.php/&lt;documento&gt;</code></td></tr>
                        <tr><td>&laquo;Aplicación desconocida&raquo; en la página de autorización</td><td>El conector se registró antes de reinstalar el módulo</td><td>Borra el conector en el cliente de IA y vuelve a añadirlo</td></tr>
                        <tr><td>&laquo;La clave de acceso no es correcta&raquo;</td><td>Token mal copiado o regenerado</td><td>Copia el Access token actual de la pestaña Configuración</td></tr>
                        <tr><td>Una app conectada deja de funcionar</td><td>Se revocó o lleva más de 90 días sin usarse</td><td>Vuelve a conectarla desde el cliente de IA</td></tr>
                        <tr><td>Host rechazado</td><td>Dominio no listado</td><td>Añádelo en <em>Parámetros de la tienda &rarr; Tráfico y SEO</em></td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ==================== 2. QUÉ LE PUEDES PEDIR ==================== -->
        <section class="dwc-section" id="dwc-sec-tools">
            <h4>2. Qué le puedes pedir al asistente</h4>
            <p>
                Estas son las acciones que el asistente puede hacer en tu tienda. Solo
                tienes que <strong>escribírselo en lenguaje normal</strong>: no hace falta
                indicar nombres técnicos ni códigos. Junto a cada acción tienes ejemplos
                de frases que puedes copiar tal cual.
            </p>
            <p>
                <span class="label label-read">consulta</span> solo lee datos, no cambia nada. &nbsp;
                <span class="label label-write">modifica</span> cambia datos reales de la tienda.
            </p>
            <div class="alert alert-info">
                <strong>Recuerda:</strong> las consultas privadas (clientes, pedidos/ventas, módulos e informes SEO/GeoIP) y todas las acciones marcadas como <span class="label label-write">modifica</span> deben habilitarse primero en la pestaña <strong>Permisos y privacidad</strong>.
            </div>

            <!-- ==================== Categoría: Tienda ==================== -->
            <h5 id="dwc-cat-tienda" style="margin-top: 25px; color: #25b9d7; text-transform: uppercase; letter-spacing: 1px; font-size: 12px;">
                <i class="icon icon-home"></i> Tienda
            </h5>

            <!-- ---------- Ver datos de la tienda ---------- -->
            <div id="dwc-tool-store-info" style="padding-top: 10px;">
                <h5>Ver los datos de la tienda &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Muestra el nombre de la tienda, la versión de PrestaShop, el idioma y la moneda por defecto y los idiomas activos. Útil para comprobar rápidamente que el asistente está conectado a tu tienda.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;Dime los datos de mi tienda.&rdquo;</p>
                    <p>&ldquo;¿Qué versión de PrestaShop tengo?&rdquo;</p>
                    <p>&ldquo;¿En qué idioma y moneda está configurada la tienda?&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Ver informe SEO ---------- -->
            <div id="dwc-tool-seo-report" style="padding-top: 25px;">
                <h5>Ver el informe SEO (DWC SEO) &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Lee el informe SEO de la tienda actual generado por el módulo <code>dwcseo</code> (salud del catálogo, oportunidades de mejora, métricas en caché de Search Console y GA4, historial diario y páginas principales). Requiere tener <code>dwcseo</code> activado; no refresca datos en Google ni modifica nada.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;Dame el informe SEO de la tienda.&rdquo;</p>
                    <p>&ldquo;¿Qué oportunidades de mejora SEO tengo ahora mismo?&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Ver informe de seguridad GeoIP ---------- -->
            <div id="dwc-tool-geoip-report" style="padding-top: 25px;">
                <h5>Ver el informe de seguridad GeoIP &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Lee la configuración de protección y las estadísticas de tráfico de la tienda actual del módulo <code>dwcgeoipsecurity</code> (países permitidos/bloqueados, política de bots, totales, serie diaria y eventos recientes). Requiere tener <code>dwcgeoipsecurity</code> activado; omite IPs, rutas y secretos.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;Muéstrame el informe de seguridad GeoIP de los últimos 30 días.&rdquo;</p>
                    <p>&ldquo;¿Qué países se han bloqueado más esta semana?&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Ver módulos instalados ---------- -->
            <div id="dwc-tool-list-modules" style="padding-top: 25px;">
                <h5>Ver módulos instalados &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Lista los módulos instalados en la tienda actual con su nombre técnico, versión y estado (activo o inactivo). Permite filtrar por texto o estado.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;¿Qué módulos activos tengo instalados?&rdquo;</p>
                    <p>&ldquo;Busca los módulos cuyo nombre contenga &lsquo;seo&rsquo;.&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Ver detalles y hooks de un módulo ---------- -->
            <div id="dwc-tool-module-info" style="padding-top: 25px;">
                <h5>Ver detalles y hooks de un módulo &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Muestra el nombre visible, descripción, autor, versión, compatibilidad con PrestaShop, si es configurable y los <strong>hooks</strong> en los que está enganchado.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;Dime en qué hooks está enganchado el módulo ps_emailsubscription.&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Ver configuración de un módulo ---------- -->
            <div id="dwc-tool-module-config" style="padding-top: 25px;">
                <h5>Ver configuración de un módulo &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Lee las claves de configuración (<code>ps_configuration</code>) de un módulo instalado. Oculta automáticamente cualquier clave sensible (contraseñas, tokens, API keys, secretos) y bloquea el acceso a <code>dwcprestamcp</code>.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;Enséñame la configuración actual del módulo blockreassurance.&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Configurar un módulo ---------- -->
            <div id="dwc-tool-update-module-config" style="padding-top: 25px;">
                <h5>Configurar un módulo &nbsp;<span class="label label-write">modifica</span></h5>
                <p>Modifica claves existentes de configuración de un módulo en la tienda actual. <strong>Nunca</strong> instala, desinstala, activa, desactiva ni reinicia módulos, y bloquea claves sensibles o críticas de la tienda. Muestra siempre una vista previa antes de aplicar.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;Revisa la configuración del módulo ps_emailsubscription y cambia el parámetro de cupón, enseñándome primero el cambio antes de aplicarlo.&rdquo;</p>
                </div>
            </div>

            <!-- ==================== Categoría: Productos ==================== -->
            <h5 id="dwc-cat-productos" style="margin-top: 35px; color: #25b9d7; text-transform: uppercase; letter-spacing: 1px; font-size: 12px;">
                <i class="icon icon-cube"></i> Productos
            </h5>

            <!-- ---------- Ver productos con stock bajo ---------- -->
            <div id="dwc-tool-low-stock" style="padding-top: 10px;">
                <h5>Ver productos con stock bajo &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Lista los productos que están por debajo de un umbral de existencias. Útil para saber qué tienes que reponer. Puedes decirle el umbral (por defecto, 5 unidades) y cuántos productos quieres ver (por defecto, 50).</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;¿Qué productos tengo con stock bajo?&rdquo;</p>
                    <p>&ldquo;Dame los productos con menos de 3 unidades.&rdquo;</p>
                    <p>&ldquo;Enséñame los 20 productos con menos stock.&rdquo;</p>
                    <p>&ldquo;¿Qué tengo agotado?&rdquo; <span class="text-muted">(umbral 0)</span></p>
                </div>
            </div>

            <!-- ---------- Buscar un producto ---------- -->
            <div id="dwc-tool-search-products" style="padding-top: 25px;">
                <h5>Buscar un producto &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Busca productos por <strong>nombre</strong> o <strong>referencia</strong> y muestra su precio, stock y si está publicado. Útil para encontrar el ID de un producto antes de actualizarlo.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;Busca el producto &lsquo;musk&rsquo;.&rdquo;</p>
                    <p>&ldquo;¿Qué productos tengo con la palabra &lsquo;vela&rsquo;?&rdquo;</p>
                    <p>&ldquo;Busca la referencia D-244165.&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Filtrar productos ---------- -->
            <div id="dwc-tool-filter-products" style="padding-top: 25px;">
                <h5>Filtrar productos &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Lista los productos que cumplen <strong>varios filtros a la vez</strong>: texto en el nombre o la referencia, <strong>categoría</strong> (con o sin subcategorías), <strong>marca</strong>, activos o desactivados, <strong>rango de precio</strong> (sin IVA) y con o sin <strong>stock</strong>. Se pueden ordenar por nombre, precio, stock o los más nuevos, e indica cuántos hay en total.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;¿Qué productos de la marca Satisfyer están sin stock?&rdquo;</p>
                    <p>&ldquo;Lista los productos activos de la categoría Para ella entre 20 y 50 €.&rdquo;</p>
                    <p>&ldquo;¿Cuáles son los productos desactivados más caros?&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Ver el stock de un producto ---------- -->
            <div id="dwc-tool-product-stock" style="padding-top: 25px;">
                <h5>Ver el stock de un producto &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Muestra las existencias de un producto. Si tiene <strong>combinaciones</strong> (tallas, colores…), desglosa el stock de cada una. Necesita el ID del producto.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;¿Cuánto stock tiene el producto 123?&rdquo;</p>
                    <p>&ldquo;Dame el stock por tallas del producto 123.&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Ver la ficha completa de un producto ---------- -->
            <div id="dwc-tool-product-details" style="padding-top: 25px;">
                <h5>Ver la ficha completa de un producto &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Muestra <strong>todo</strong> sobre un producto: categorías, marca, proveedor, precio de coste, precio <strong>con y sin IVA</strong> (y con descuento si lo tiene), EAN/UPC/ISBN/MPN, imágenes con su texto alternativo, combinaciones con su stock, características y etiquetas. Necesita el ID del producto.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;Dame la ficha completa del producto 123.&rdquo;</p>
                    <p>&ldquo;¿Qué marca y proveedor tiene el producto 123?&rdquo;</p>
                    <p>&ldquo;¿Cuánto cuesta el 123 con IVA?&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Ver combinaciones que se agotan ---------- -->
            <div id="dwc-tool-low-stock-combinations" style="padding-top: 25px;">
                <h5>Ver combinaciones que se agotan &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Lista las <strong>combinaciones</strong> (tallas, colores…) de productos activos que tienen el stock por debajo del límite que indiques (por defecto, 2 unidades). Se puede consultar todo el catálogo o un solo producto.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;¿Qué tallas o colores se están agotando?&rdquo;</p>
                    <p>&ldquo;Combinaciones con 0 unidades.&rdquo;</p>
                    <p>&ldquo;¿Qué tallas del producto 123 quedan con menos de 3?&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Ver productos que no se venden ---------- -->
            <div id="dwc-tool-unsold-products" style="padding-top: 25px;">
                <h5>Ver productos que no se venden &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Lista los productos <strong>activos con stock</strong> que no se han vendido en los últimos días que indiques (por defecto, 90). Muestra el stock, la fecha de la última venta y cuándo se dio de alta. Sirve para detectar <strong>stock parado</strong>.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;¿Qué productos no se han vendido en los últimos 90 días?&rdquo;</p>
                    <p>&ldquo;Stock parado de los últimos 6 meses.&rdquo;</p>
                    <p>&ldquo;¿Qué productos tengo con stock y sin ventas este año?&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Ver productos no disponibles ---------- -->
            <div id="dwc-tool-unavailable-products" style="padding-top: 25px;">
                <h5>Ver productos no disponibles &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Lista los productos <strong>desactivados</strong>, o los que están <strong>activos pero con stock 0</strong>. Estos últimos siguen apareciendo en la tienda, y la respuesta indica si aun así se pueden pedir (pedidos sin stock permitidos).</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;¿Qué productos están activos pero sin stock?&rdquo;</p>
                    <p>&ldquo;Dame los productos desactivados.&rdquo;</p>
                    <p>&ldquo;¿Qué se ve en la tienda pero no se puede comprar?&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Detectar productos sin imagen, sin categoría o sin EAN ---------- -->
            <div id="dwc-tool-catalog-issues" style="padding-top: 25px;">
                <h5>Detectar productos sin imagen, sin categoría o sin EAN &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Revisa el catálogo y lista los productos <strong>sin imagen</strong>, <strong>sin categoría</strong> (solo están en Inicio o en ninguna) o <strong>sin EAN</strong> (ni en el producto ni en sus combinaciones). Por defecto solo revisa los productos activos.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;¿Qué productos no tienen imagen?&rdquo;</p>
                    <p>&ldquo;Dame los productos sin categoría.&rdquo;</p>
                    <p>&ldquo;¿Qué productos no tienen EAN?&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Ver descuentos de productos ---------- -->
            <div id="dwc-tool-product-discounts" style="padding-top: 25px;">
                <h5>Ver descuentos de productos &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Lista los <strong>precios específicos</strong> (rebajas) de los productos: cuánto descuentan (porcentaje o importe), <strong>desde y hasta cuándo</strong>, desde qué cantidad y si son solo para un cliente, grupo, país o moneda. Puedes ver los vigentes, los programados o todos, y también filtrar por producto.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;¿Qué productos tienen descuento ahora mismo?&rdquo;</p>
                    <p>&ldquo;¿Hasta cuándo dura la rebaja del producto 123?&rdquo;</p>
                    <p>&ldquo;¿Hay descuentos programados para más adelante?&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Ver las categorías ---------- -->
            <div id="dwc-tool-list-categories" style="padding-top: 25px;">
                <h5>Ver las categorías &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Lista las <strong>categorías</strong> de la tienda (o las que contengan un texto) con su categoría padre y cuántos productos tiene cada una. Sirve para que el asistente encuentre la categoría correcta antes de hacer un cambio.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;¿Qué categorías tiene la tienda?&rdquo;</p>
                    <p>&ldquo;Busca la categoría de succionadores.&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Ver las marcas ---------- -->
            <div id="dwc-tool-list-brands" style="padding-top: 25px;">
                <h5>Ver las marcas &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Lista las <strong>marcas</strong> (fabricantes) de la tienda, o las que contengan un texto, con cuántos productos tiene cada una.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;¿Qué marcas tengo?&rdquo;</p>
                    <p>&ldquo;¿Cuántos productos hay de Satisfyer?&rdquo;</p>
                </div>
            </div>
            <div id="dwc-tool-list-attributes" style="padding-top: 25px;">
                <h5>Ver los atributos de las combinaciones &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Lista los <strong>grupos de atributos</strong> (talla, color…) con sus <strong>valores</strong> e IDs. El asistente la usa antes de crear una combinación para saber qué valores existen.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;¿Qué colores y tallas tengo dados de alta?&rdquo;</p>
                    <p>&ldquo;¿Qué valores tiene el atributo Color?&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Ver las características ---------- -->
            <div id="dwc-tool-list-features" style="padding-top: 25px;">
                <h5>Ver las características &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Lista las <strong>características</strong> de la tienda (material, tamaño, para quién…), o las que contengan un texto, con sus <strong>valores predefinidos</strong>. Los textos personalizados de cada producto no aparecen aquí; se ven en la ficha del producto.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;¿Qué características tengo?&rdquo;</p>
                    <p>&ldquo;¿Qué valores tiene la característica Texturas?&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Actualizar un producto ---------- -->
            <div id="dwc-tool-update-product" style="padding-top: 25px;">
                <h5>Actualizar un producto &nbsp;<span class="label label-write">modifica</span></h5>
                <p>
                    Cambia datos de un producto existente. Solo cambia lo que le pidas; el resto
                    queda como estaba. Puedes cambiar:
                </p>
                <ul>
                    <li><strong>Precio</strong> de venta, <strong>precio de coste</strong> y <strong>regla de IVA</strong>.</li>
                    <li><strong>Nombre</strong>, <strong>referencia</strong> y códigos <strong>EAN, UPC, ISBN y MPN</strong>.</li>
                    <li><strong>Peso</strong> y <strong>medidas</strong> del paquete (ancho, alto y fondo).</li>
                    <li><strong>Stock</strong>, <strong>cantidad mínima</strong> de compra y qué hacer <strong>sin stock</strong> (aceptar o rechazar pedidos).</li>
                    <li><strong>Ocultarlo o publicarlo</strong>, dónde se muestra (catálogo, búsqueda, ambos o ninguno), si <strong>se puede pedir</strong> y si <strong>se ve el precio</strong>.</li>
                    <li><strong>Estado</strong> (nuevo, usado o reacondicionado) y la <strong>etiqueta de oferta</strong>.</li>
                    <li><strong>URL amigable</strong> y los <strong>textos de disponibilidad</strong> (con stock y sin stock).</li>
                </ul>
                <p>
                    El <strong>nombre</strong>, la <strong>URL amigable</strong> y los <strong>textos de disponibilidad</strong>
                    se cambian solo en el idioma principal de la tienda, o en el que le indiques; las traducciones
                    a otros idiomas no se tocan.
                </p>
                <p>
                    Necesita saber <strong>de qué producto hablas</strong>, así que dale su ID
                    (el número que ves en el listado del back office).
                </p>

                <div class="alert alert-warning">
                    <strong>Ojo con "poner en oferta":</strong> esta acción solo enciende
                    la <em>etiqueta visual</em> "¡En oferta!" en la ficha del producto. <strong>No
                    baja el precio ni configura ningún descuento.</strong> Para una rebaja real
                    (que el precio baje de verdad) usa <a href="#dwc-tool-create-discount">Crear un descuento</a>.
                </div>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p><strong>Cambiar stock</strong></p>
                    <p>&ldquo;Pon 20 unidades de stock al producto 123.&rdquo;</p>
                </div>
                <div class="dwc-example">
                    <p><strong>Cambiar precio y peso</strong></p>
                    <p>&ldquo;Actualiza el producto 123: precio 15,90 y peso 1,5.&rdquo;</p>
                </div>
                <div class="dwc-example">
                    <p><strong>Cambiar el nombre o la referencia</strong></p>
                    <p>&ldquo;Cambia el nombre del producto 123 a &lsquo;Vela aromática lavanda&rsquo;.&rdquo;</p>
                    <p>&ldquo;Ponle al producto 123 la referencia VEL-LAV-01.&rdquo;</p>
                </div>
                <div class="dwc-example">
                    <p><strong>Códigos y precio de coste</strong></p>
                    <p>&ldquo;Ponle al producto 123 el EAN 8412345678905 y un precio de coste de 6,20.&rdquo;</p>
                </div>
                <div class="dwc-example">
                    <p><strong>Sin stock y cantidad mínima</strong></p>
                    <p>&ldquo;Que el producto 123 no acepte pedidos cuando se quede sin stock.&rdquo;</p>
                    <p>&ldquo;Pon una cantidad mínima de 2 unidades al producto 123.&rdquo;</p>
                </div>
                <div class="dwc-example">
                    <p><strong>URL y textos de disponibilidad</strong></p>
                    <p>&ldquo;Cambia la URL del producto 123 a vela-aromatica-lavanda.&rdquo;</p>
                    <p>&ldquo;Pon en el producto 123 el texto &lsquo;Envío en 24 h&rsquo; cuando hay stock.&rdquo;</p>
                </div>
                <div class="dwc-example">
                    <p><strong>Cambiar el nombre en otro idioma</strong></p>
                    <p>&ldquo;Pon el nombre en inglés del producto 123 a &lsquo;Lavender scented candle&rsquo;.&rdquo;</p>
                </div>
                <div class="dwc-example">
                    <p><strong>Ocultar o publicar en la web</strong></p>
                    <p>&ldquo;Oculta el producto 123 del catálogo.&rdquo;</p>
                    <p>&ldquo;Publica el producto 123.&rdquo;</p>
                </div>
                <div class="dwc-example">
                    <p><strong>Marcar la etiqueta de oferta</strong> <span class="text-muted">(solo la etiqueta, no baja el precio)</span></p>
                    <p>&ldquo;Marca el producto 123 con la etiqueta de en oferta.&rdquo;</p>
                    <p>&ldquo;Quita la etiqueta de oferta al producto 123.&rdquo;</p>
                </div>

                <p><strong>Buenas prácticas:</strong></p>
                <ul>
                    <li>Cuando haga un cambio, el asistente te dirá exactamente qué modificó. Revísalo antes de dar por hecho el cambio.</li>
                    <li>Si te equivocas al pedirlo, dile <em>&ldquo;deshaz&rdquo;</em> con el valor anterior y vuelve a lanzarlo (por ejemplo, <em>&ldquo;vuelve a poner el precio del producto 123 en 12,50&rdquo;</em>).</li>
                    <li>El asistente no puede borrar productos ni tocar los pedidos: solo modifica los campos indicados arriba.</li>
                </ul>
            </div>

            <!-- ---------- Actualizar el stock de una combinación ---------- -->
            <div id="dwc-tool-update-combination-stock" style="padding-top: 25px;">
                <h5>Actualizar el stock de una combinación &nbsp;<span class="label label-write">modifica</span></h5>
                <p>Cambia las existencias de <strong>una sola combinación</strong> (una talla, un color…) de un producto. PrestaShop recalcula solo el stock total del producto. Si no sabes qué combinación es, el asistente la busca antes con &ldquo;Ver el stock de un producto&rdquo;.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;Pon 10 unidades de la talla M del producto 123.&rdquo;</p>
                    <p>&ldquo;La talla L en rojo del 123 está agotada, ponla a 0.&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Editar una combinación ---------- -->
            <div id="dwc-tool-update-combination" style="padding-top: 25px;">
                <h5>Editar una combinación &nbsp;<span class="label label-write">modifica</span></h5>
                <p>Cambia los datos de <strong>una combinación</strong> (una talla, un color…): el <strong>suplemento de precio</strong> sin IVA (puede ser negativo), la <strong>referencia</strong>, el <strong>EAN-13</strong>, el <strong>peso</strong> que añade y si es la <strong>combinación por defecto</strong> (la que se ve al abrir el producto). Solo cambia lo que pidas; el stock se cambia con &ldquo;Actualizar el stock de una combinación&rdquo;.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;La talla XL del producto 123 cuesta 2 € más.&rdquo;</p>
                    <p>&ldquo;Pon la referencia CAM-123-ROJO al color rojo del 123.&rdquo;</p>
                    <p>&ldquo;Que el color negro sea la combinación por defecto del 123.&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Crear una combinación ---------- -->
            <div id="dwc-tool-create-combination" style="padding-top: 25px;">
                <h5>Crear una combinación &nbsp;<span class="label label-write">modifica</span></h5>
                <p>Añade una <strong>combinación nueva</strong> a un producto a partir de <strong>un valor de cada atributo</strong> (por ejemplo talla M + color rojo), con su suplemento de precio, referencia, EAN, peso y stock inicial. Si el producto ya tiene combinaciones, la nueva debe usar los mismos atributos (si las demás son talla + color, esta también). No crea valores nuevos: si falta un color o una talla, hay que darlo de alta antes en <em>Catálogo &rarr; Atributos y características</em>.</p>
                <div class="alert alert-warning">
                    Si es la <strong>primera combinación</strong> del producto, su stock pasa a ser la suma del de sus combinaciones: las unidades que tenía sin combinaciones dejan de contar. El asistente te lo avisará.
                </div>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;Añade al producto 123 la talla XXL en negro con 5 unidades.&rdquo;</p>
                    <p>&ldquo;Crea el color azul para el 123, 1,50 € más caro, referencia CAM-123-AZUL.&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Activar o desactivar productos en bloque ---------- -->
            <div id="dwc-tool-bulk-set-active" style="padding-top: 25px;">
                <h5>Activar o desactivar productos en bloque &nbsp;<span class="label label-write">modifica</span></h5>
                <p><strong>Publica</strong> u <strong>oculta</strong> muchos productos a la vez: una lista de IDs y/o todos los de una categoría (con o sin subcategorías) o marca, y opcionalmente solo los que están <strong>sin stock</strong>. Los que ya están en ese estado no se tocan. Máximo 500 productos por vez.</p>
                <div class="alert alert-warning">
                    <strong>Siempre en dos pasos.</strong> Primero el asistente te enseña una <strong>vista previa</strong> con cuántos productos cambian. <strong>No se aplica nada</strong> hasta que tú lo confirmes; lo exige el propio módulo.
                </div>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;Desactiva los productos sin stock de la marca Shunga.&rdquo;</p>
                    <p>&ldquo;Activa los productos 12, 38 y 62.&rdquo;</p>
                    <p>&ldquo;Oculta toda la categoría Navidad, incluidas sus subcategorías.&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Cambiar precios en bloque ---------- -->
            <div id="dwc-tool-bulk-update-prices" style="padding-top: 25px;">
                <h5>Cambiar precios en bloque &nbsp;<span class="label label-write">modifica</span></h5>
                <p>Sube o baja el precio (sin IVA) de <strong>todos los productos</strong> de una categoría y/o marca, en <strong>porcentaje</strong> o en <strong>importe fijo</strong>. Puede incluir las subcategorías. No cambia el suplemento de precio de las combinaciones.</p>
                <div class="alert alert-warning">
                    <strong>Siempre en dos pasos.</strong> Primero el asistente te enseña una <strong>vista previa</strong>: cuántos productos cambian y su precio antes y después. <strong>No se aplica nada</strong> hasta que tú lo confirmes. Es el propio módulo el que lo exige, no depende del asistente. Revisa bien la vista previa: si repites una subida, se aplica otra vez sobre el precio ya subido.
                </div>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;Sube un 5 % los precios de la categoría Succionadores.&rdquo;</p>
                    <p>&ldquo;Baja 2 € todos los productos de la marca Satisfyer.&rdquo;</p>
                    <p>&ldquo;Sube un 10 % la categoría Para ella, incluidas sus subcategorías.&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Crear un descuento ---------- -->
            <div id="dwc-tool-create-discount" style="padding-top: 25px;">
                <h5>Crear un descuento &nbsp;<span class="label label-write">modifica</span></h5>
                <p>Crea una <strong>rebaja</strong> para un producto: un <strong>porcentaje</strong> o un <strong>importe</strong>, opcionalmente <strong>entre dos fechas</strong>. Puede ser para todas las combinaciones o solo una, y desde una cantidad mínima. Se aplica a todos los clientes.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;Pon un 15 % de descuento al producto 123 hasta el 31 de diciembre.&rdquo;</p>
                    <p>&ldquo;Rebaja 5 € el 123 del 1 al 15 de noviembre.&rdquo;</p>
                    <p>&ldquo;Descuento del 20 % en la talla M del 123 este fin de semana.&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Cambiar un descuento ---------- -->
            <div id="dwc-tool-update-discount" style="padding-top: 25px;">
                <h5>Cambiar un descuento &nbsp;<span class="label label-write">modifica</span></h5>
                <p>Modifica una rebaja que ya existe: el <strong>porcentaje o importe</strong>, las <strong>fechas</strong> de inicio y fin (también quitarlas para que no caduque) y la cantidad mínima. Solo cambia lo que pidas. El asistente primero busca la rebaja con &ldquo;Ver descuentos de productos&rdquo;. Las que vienen de una <em>regla de precios del catálogo</em> se cambian en el back office.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;Alarga hasta el 15 de enero el descuento del producto 123.&rdquo;</p>
                    <p>&ldquo;Sube al 25 % la rebaja del 123.&rdquo;</p>
                    <p>&ldquo;Quita la fecha de fin del descuento del 123.&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Quitar un descuento ---------- -->
            <div id="dwc-tool-delete-discount" style="padding-top: 25px;">
                <h5>Quitar un descuento &nbsp;<span class="label label-write">modifica</span></h5>
                <p>Elimina una rebaja de un producto. El asistente primero busca la rebaja con &ldquo;Ver descuentos de productos&rdquo; y luego la borra. Las rebajas que vienen de una <em>regla de precios del catálogo</em> no se pueden quitar desde aquí: hay que cambiar la regla en el back office.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;Quita el descuento del producto 123.&rdquo;</p>
                    <p>&ldquo;Elimina las rebajas que terminan hoy.&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Cambiar las categorías de un producto ---------- -->
            <div id="dwc-tool-update-categories" style="padding-top: 25px;">
                <h5>Cambiar las categorías de un producto &nbsp;<span class="label label-write">modifica</span></h5>
                <p><strong>Añade</strong> o <strong>quita</strong> categorías de un producto y cambia su <strong>categoría principal</strong>. El producto siempre se queda con al menos una categoría. Si quitas la categoría principal, hay que indicar cuál será la nueva.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;Añade el producto 123 a la categoría Ideas para regalar.&rdquo;</p>
                    <p>&ldquo;Quita el 123 de la categoría Ofertas.&rdquo;</p>
                    <p>&ldquo;Pon Para ella como categoría principal del 123.&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Cambiar la marca de un producto ---------- -->
            <div id="dwc-tool-set-brand" style="padding-top: 25px;">
                <h5>Cambiar la marca de un producto &nbsp;<span class="label label-write">modifica</span></h5>
                <p>Asigna una <strong>marca</strong> (fabricante) a un producto, o se la quita.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;Pon la marca Womanizer al producto 123.&rdquo;</p>
                    <p>&ldquo;Quita la marca del producto 123.&rdquo;</p>
                </div>
            </div>
            <div id="dwc-tool-update-features" style="padding-top: 25px;">
                <h5>Cambiar las características de un producto &nbsp;<span class="label label-write">modifica</span></h5>
                <p>
                    Asigna o quita <strong>características</strong> de un producto. Puedes usar un
                    <strong>valor predefinido</strong> (por ejemplo, Texturas: Textura Lisa) o escribir un
                    <strong>texto personalizado</strong> solo para ese producto. Al asignar una característica
                    se sustituye el valor que tuviera; las características que no menciones se quedan como estaban.
                </p>
                <p>
                    Un texto personalizado nuevo se guarda en todos los idiomas, para que ninguno quede vacío.
                    Si el producto ya tenía un texto personalizado en esa característica, solo se cambia en el
                    idioma principal o en el que le indiques, y las traducciones no se tocan.
                </p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p><strong>Valor predefinido</strong></p>
                    <p>&ldquo;Ponle al producto 123 la característica Texturas: Textura Lisa.&rdquo;</p>
                </div>
                <div class="dwc-example">
                    <p><strong>Texto personalizado</strong></p>
                    <p>&ldquo;En el producto 123, pon como Material &lsquo;Silicona médica&rsquo;.&rdquo;</p>
                    <p>&ldquo;Traduce al inglés el material del producto 123: &lsquo;Medical-grade silicone&rsquo;.&rdquo;</p>
                </div>
                <div class="dwc-example">
                    <p><strong>Quitar</strong></p>
                    <p>&ldquo;Quita la característica Nivel de experiencia del producto 123.&rdquo;</p>
                </div>
            </div>
            <div id="dwc-tool-update-images" style="padding-top: 25px;">
                <h5>Textos alternativos y portada de las imágenes &nbsp;<span class="label label-write">modifica</span></h5>
                <p>
                    Cambia el <strong>texto alternativo</strong> de las imágenes de un producto (el que leen
                    Google y los lectores de pantalla), rellena de una vez el de todas las imágenes que
                    <strong>no lo tengan</strong>, y elige qué imagen es la <strong>portada</strong>.
                    No sube ni borra imágenes.
                </p>
                <p>
                    Los textos se cambian solo en el idioma principal de la tienda, o en el que le indiques;
                    las traducciones no se tocan. Para saber qué imágenes tiene un producto, pide antes su ficha.
                </p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;Pon a las imágenes sin texto alternativo del producto 123 el texto &lsquo;Vela aromática de lavanda&rsquo;.&rdquo;</p>
                    <p>&ldquo;Propón textos alternativos para las imágenes del producto 123 y guárdalos cuando te dé el visto bueno.&rdquo;</p>
                    <p>&ldquo;Pon la segunda imagen del producto 123 como portada.&rdquo;</p>
                </div>
            </div>
            <div id="dwc-tool-update-tags" style="padding-top: 25px;">
                <h5>Cambiar las etiquetas de un producto &nbsp;<span class="label label-write">modifica</span></h5>
                <p>
                    Añade o quita <strong>etiquetas</strong> de un producto, o sustituye todas de una vez.
                    Las etiquetas ayudan al buscador de la tienda a encontrar el producto. Se cambian solo en
                    el idioma principal o en el que le indiques; las de otros idiomas no se tocan. Las etiquetas
                    actuales aparecen en la ficha del producto.
                </p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;Añade las etiquetas relax y aromaterapia al producto 123.&rdquo;</p>
                    <p>&ldquo;Quita la etiqueta oferta del producto 123.&rdquo;</p>
                    <p>&ldquo;Deja en el producto 123 solo las etiquetas vela, lavanda y regalo.&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Detectar productos con descripciones incompletas ---------- -->
            <div id="dwc-tool-missing-content" style="padding-top: 25px;">
                <h5>Detectar productos con descripciones incompletas &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Revisa los <strong>productos</strong> del catálogo y lista los que tienen <strong>descripciones incompletas</strong>: sin descripción corta, sin descripción larga, sin meta título o sin meta descripción. También puedes pedir los que la tienen <strong>demasiado corta</strong> (indicando un mínimo de caracteres).</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;¿Qué productos no tienen descripción corta?&rdquo;</p>
                    <p>&ldquo;Dame los productos sin meta descripción.&rdquo;</p>
                    <p>&ldquo;¿Qué productos tienen una descripción muy pobre (menos de 100 caracteres)?&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Ver las descripciones de un producto ---------- -->
            <div id="dwc-tool-product-content" style="padding-top: 25px;">
                <h5>Ver las descripciones de un producto &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Muestra las <strong>descripciones</strong> (corta y larga) y el <strong>SEO</strong> (meta título y meta descripción) de un producto, con su longitud. Es el paso previo para que el asistente lo revise y te proponga mejoras.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;Enséñame la descripción del producto 233.&rdquo;</p>
                    <p>&ldquo;Revisa la descripción del producto 233 y dime cómo mejorarlo.&rdquo;</p>
                    <p>&ldquo;¿El SEO del producto 233 está bien?&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Mejorar la descripción ---------- -->
            <div id="dwc-tool-update-description" style="padding-top: 25px;">
                <h5>Mejorar la descripción de un producto &nbsp;<span class="label label-write">modifica</span></h5>
                <p>Guarda una <strong>descripción corta y/o larga</strong> nueva para un producto. Por defecto se guarda en el idioma principal de la tienda, pero también puede guardarse en <strong>otro idioma</strong>: así el asistente puede <strong>traducir</strong> la descripción y guardarla en cada idioma. Lo normal es pedirle al asistente que la <em>redacte o mejore</em> y luego la aplique con tu visto bueno.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;Mejora la descripción del producto 233 y aplícala.&rdquo;</p>
                    <p>&ldquo;Escribe una descripción más vendedora para el 233 y guárdala.&rdquo;</p>
                    <p>&ldquo;Traduce la descripción del 233 al inglés y al francés y guárdalas.&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Mejorar el SEO (meta) ---------- -->
            <div id="dwc-tool-update-meta" style="padding-top: 25px;">
                <h5>Mejorar el SEO (meta) de un producto &nbsp;<span class="label label-write">modifica</span></h5>
                <p>Guarda el <strong>meta título</strong> y/o la <strong>meta descripción</strong> (lo que se ve en Google) de un producto, en el idioma principal o en otro idioma de la tienda. Ideal para pedirle al asistente que optimice el SEO (o lo traduzca) y lo aplique.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;Optimiza el SEO del producto 233 y guárdalo.&rdquo;</p>
                    <p>&ldquo;Ponle una meta descripción de unos 150 caracteres al 233.&rdquo;</p>
                    <p>&ldquo;Traduce el SEO del 233 al inglés.&rdquo;</p>
                </div>
            </div>

            <!-- ==================== Categoría: Pedidos y ventas ==================== -->
            <h5 id="dwc-cat-pedidos" style="margin-top: 35px; color: #25b9d7; text-transform: uppercase; letter-spacing: 1px; font-size: 12px;">
                <i class="icon icon-shopping-cart"></i> Pedidos y ventas
            </h5>

            <!-- ---------- Ver pedidos por estado ---------- -->
            <div id="dwc-tool-orders-by-status" style="padding-top: 10px;">
                <h5>Ver pedidos por estado &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Lista los pedidos recientes. Puedes filtrar por su <strong>estado</strong> (pendiente de pago, enviado, entregado…) para ver solo los que te interesan. Muestra referencia, cliente, total y estado.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;¿Qué pedidos tengo pendientes de pago?&rdquo;</p>
                    <p>&ldquo;Enséñame los últimos pedidos enviados.&rdquo;</p>
                    <p>&ldquo;Dame los 10 pedidos más recientes.&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Ver ventas por fechas ---------- -->
            <div id="dwc-tool-sales-range" style="padding-top: 25px;">
                <h5>Ver ventas por fechas &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Resumen de ventas de un periodo: <strong>total facturado</strong>, <strong>número de pedidos</strong> y <strong>ticket medio</strong>. Por defecto cuenta solo pedidos válidos (pagados).</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;¿Cuánto he facturado del 1 al 30 de septiembre?&rdquo;</p>
                    <p>&ldquo;Ventas de este mes.&rdquo;</p>
                    <p>&ldquo;¿Cuál fue mi ticket medio la semana pasada?&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Ver los más vendidos ---------- -->
            <div id="dwc-tool-top-selling" style="padding-top: 25px;">
                <h5>Ver los productos más vendidos &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Lista los productos que más se han vendido (por unidades) en un periodo, con la cantidad vendida y los ingresos de cada uno. Útil para saber qué funciona mejor.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;¿Cuáles son mis 5 productos más vendidos?&rdquo;</p>
                    <p>&ldquo;Top 10 de ventas de septiembre.&rdquo;</p>
                    <p>&ldquo;¿Qué se ha vendido más este mes?&rdquo;</p>
                </div>
            </div>

            <!-- ---------- Ver carritos abandonados ---------- -->
            <div id="dwc-tool-abandoned-carts" style="padding-top: 25px;">
                <h5>Ver carritos abandonados &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Muestra los carritos que tienen productos pero <strong>no llegaron a convertirse en pedido</strong>, dentro de los últimos días que indiques (por defecto, 7). Incluye el cliente y cuántos artículos dejó.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;¿Tengo carritos abandonados esta semana?&rdquo;</p>
                    <p>&ldquo;Carritos abandonados de los últimos 30 días.&rdquo;</p>
                </div>
            </div>

            <!-- ==================== Categoría: Clientes ==================== -->
            <h5 id="dwc-cat-clientes" style="margin-top: 35px; color: #25b9d7; text-transform: uppercase; letter-spacing: 1px; font-size: 12px;">
                <i class="icon icon-user"></i> Clientes
            </h5>

            <!-- ---------- Buscar o listar clientes ---------- -->
            <div id="dwc-tool-customers" style="padding-top: 10px;">
                <h5>Buscar o listar clientes &nbsp;<span class="label label-read">consulta</span></h5>
                <p>Busca clientes por <strong>email</strong>, o lista los <strong>registrados más recientemente</strong>. Muestra nombre, email, fecha de registro y si están activos.</p>

                <p><strong>Ejemplos de frases:</strong></p>
                <div class="dwc-example">
                    <p>&ldquo;Busca al cliente con email juan@ejemplo.com.&rdquo;</p>
                    <p>&ldquo;¿Quiénes son mis últimos clientes registrados?&rdquo;</p>
                    <p>&ldquo;Dame los 20 clientes más recientes.&rdquo;</p>
                </div>
            </div>

            <!-- Aquí se añadirán nuevas acciones conforme se habiliten. -->
        </section>

    </div>
</div>
{/literal}
