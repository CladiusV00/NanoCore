<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editor de Formularios Drag and Drop - Estilo Avanzado</title>
    <link rel="icon" href="public/img/FlowForm/FlowForm-Logo.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="public/css/FormFlow/FormFlowStyles.css" type="text/css">
</head>
<body>

<!-- MODAL DE CONDICIONES -->
<div class="modal-overlay" id="conditionsModalOverlay">
    <div class="conditions-modal">
        <!-- Header -->
        <div class="modal-header">
            <div>
                <h2>Reglas de Visibilidad</h2>
                <div class="modal-header-subtitle">Configura cuándo mostrar este componente</div>
            </div>
            <button class="modal-close-btn" id="modalCloseBtn" type="button">×</button>
        </div>

        <!-- Contenido -->
        <div class="modal-content">
            <h3>Condiciones Lógicas</h3>
            <small>El componente se mostrará SOLO SI se cumple al menos una de estas condiciones.</small>
            
            <!-- Contenedor de reglas -->
            <div class="modal-conditions-list" id="modalConditionsList"></div>

            <!-- Botón agregar condición -->
            <button class="modal-add-condition-btn" id="modalAddConditionBtn" type="button">
                <i class="fas fa-plus"></i> Agregar Condición
            </button>
        </div>

        <!-- Footer -->
        <div class="modal-footer">
            <button class="modal-btn modal-btn-cancel" id="modalCancelBtn" type="button">
                <i class="fas fa-times"></i> Cancelar
            </button>
            <button class="modal-btn modal-btn-save" id="modalSaveBtn" type="button">
                <i class="fas fa-check"></i> Guardar Condiciones
            </button>
        </div>
    </div>
</div>

    <nav class="navbar">

        <a href="#" class="btn btn-sidebar" id="toggle-left"><i class="fas fa-bars"></i> Componentes</a> 
        <div class="navbar-brand">Flow Form</div>
        
        <div style="display:flex; gap:10px;">

            <button id="toggle-preview" class="btn-sidebar"><i class="fas fa-eye"></i> Vista Previa</button>
            <button id="export-json-btn" class="btn-sidebar" title="Guardar Proyecto">
                <i class="fas fa-file-code"></i> Guardar JSON
            </button>
            <button id="import-json-btn" class="btn-sidebar" title="Cargar Proyecto">
                <i class="fas fa-upload"></i> Cargar JSON
            </button>
            <button id="generate-survey" class="btn-sidebar">
                <i class="fas fa-file-code"></i> Subir Encuesta
            </button>
            <button id="export-form-btn" class="btn-sidebar">
                <i class="fas fa-download"></i> Exportar HTML
            </button>
            <a href="#" class="btn btn-sidebar btn-right" id="toggle-global-config"><i class="fas fa-cog"></i> Global</a>
        </div>

        <input type="file" id="import-json-input" style="display: none;" accept=".json">
        
    </nav>
    
    <div class="sidebar left-sidebar" id="left-sidebar">
        <a href="#" class="close-btn" id="close-left">&times;</a>
        <h3>Bloques de Entrada</h3>
        <div class="component-list">
            <div class="draggable-item" draggable="true" data-type="text">
                <i class="fas fa-font"></i> Texto Corto
                <span class="description">Recoge una línea de texto simple (nombre, título, etc.)</span>
            </div>
            <div class="draggable-item" draggable="true" data-type="textArea">
                <i class="fas fa-align-left"></i> Texto Largo
                <span class="description">Recoge párrafos de texto (comentarios, descripciones).</span>
            </div>
            <div class="draggable-item" draggable="true" data-type="number">
                <i class="fas fa-hashtag"></i> Entrada Numérica
                <span class="description">Acepta solo valores numéricos (edad, cantidad, precio).</span>
            </div> 
            <div class="draggable-item" draggable="true" data-type="date">
                <i class="fas fa-calendar-alt"></i> Selector de Fecha
                <span class="description">Permite seleccionar una fecha del calendario.</span>
            </div> 
            <div class="draggable-item" draggable="true" data-type="rating">
                <i class="fas fa-star"></i> Calificación (Rating)
                <span class="description">Puntuación visual con estrellas.</span>
            </div> 
            <div class="draggable-item" draggable="true" data-type="select">
                <i class="fas fa-list"></i> Lista Desplegable
                <span class="description">Permite elegir una opción de un menú desplegable.</span>
            </div>
            <div class="draggable-item" draggable="true" data-type="checkbox-group">
                <i class="fas fa-check-square"></i> Grupo de Checkbox
                <span class="description">Permite seleccionar varias opciones.</span>
            </div>
            <div class="draggable-item" draggable="true" data-type="radio-group">
                <i class="fas fa-dot-circle"></i> Grupo de Radio
                <span class="description">Permite seleccionar solo una opción.</span>
            </div>
            <div class="draggable-item" draggable="true" data-type="progress">
                <i class="fas fa-tasks"></i> Barra de Progreso
                <span class="description">Visualización del progreso completado</span>
            </div>

        </div>
    </div>

    <main id="main-content" class="main-content">
        <h1>Diseña y Organiza tus Componentes</h1>
        <div class="form-area" id="form-area">
            <div id="logo-container"></div> 
            <div id="form-title-display">Formulario sin Título</div>
            <div id="form-description-display">Esta es la descripción general del formulario.</div>

            <p class="placeholder">Arrastra un componente desde el panel izquierdo aquí.</p>
        </div>
    </main>

    <div class="properties-panel" id="properties-panel">
        <div class="panel-header">
            <h3 id="panel-title">Configuración</h3>
            <button class="close-panel-btn" id="close-properties">&times;</button>
        </div>
        
        <div class="panel-content">
            <div id="component-config">
                <h3>Propiedades del Componente</h3>
                
                <label>Etiqueta de Campo:</label>
                <input type="text" id="edit-label" class="edit-input">
                
                <label class="checkbox-label">
                    <input type="checkbox" id="edit-required">
                    Campo Obligatorio
                </label>

                <div id="options-editor" style="display: none;">
                    <hr style="margin: 20px 0;">
                    <h3>Opciones de Lista</h3>
                    <div id="options-list" class="options-list">
                        </div>
                    <button type="button" id="add-option-btn" class="action-btn">
                        <i class="fas fa-plus"></i> Añadir Opción
                    </button>
                </div>
                
                <div id="regex-controls" style="display: none;">
                    <hr style="margin: 15px 0;">
                    <h4>Regla de Validación (Opcional)</h4>
                    <label>Expresión Regular (Regex):</label>
                    <input type="text" id="edit-regex" class="edit-input" placeholder="Ej: ^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$">
                    <small>Se aplica a Textos y Números.</small>
                    
                    <label for="edit-regex-preset">Presets Comunes:</label>
                    <select id="edit-regex-preset" class="edit-input">
                        <option value="">-- Ninguno --</option>
                        <option value="email">Correo Electrónico</option>
                        <option value="phone">Teléfono</option>
                        <option value="zip">Código Postal</option>
                    </select>
                </div>

                <hr style="margin: 20px 0;">
                <h3>📋 Reglas de Visibilidad Lógica Condicional</h3>
                <small>Mostrar este componente SOLO SI se cumple una condición específica en otro campo.</small>
                
                <div id="conditions-summary" style="margin: 15px 0;">
                <!-- Se llena dinámicamente con JavaScript -->
                </div>

                <!-- Botón mejorado para agregar/editar condiciones -->
                <button id="add-condition-btn" class="action-btn secondary-btn" type="button" style="width: 100%;">
                <i class="fas fa-cog"></i> Configurar Reglas de Visibilidad
                </button>


                <div id="options-editor" style="display: none;">
                    <hr style="margin: 15px 0;">
                    <h4>Opciones de la Lista/Grupo</h4>
                    <div class="options-list" id="options-list">
                        </div>
                    <button id="add-option-btn" class="action-btn">+ Añadir Opción</button>
                </div>
                
                <div id="custom-css-control">
                    <hr style="margin: 15px 0;">
                    <h4>🎨 CSS Personalizado</h4>
                    <p style="font-size: 0.8em; color: #666;">ID: <span id="display-component-id" style="font-weight:bold; color:#007bff;"></span></p>
                    <small>Usa <code>#id</code> para referirte a este componente.</small>
                    <textarea id="edit-custom-css" class="edit-input" rows="6" placeholder="#id { background: yellow; }&#10;#id label { color: red; }"></textarea>
                </div>

                <hr style="margin: 20px 0;">
                
                <button id="save-properties" class="action-btn save-btn">Guardar Cambios del Componente</button>
                <input type="hidden" id="editing-component-id"> 
            </div>
            
            <div id="global-config" style="display: none;">
                <h2>Configuración General</h2>
                
                <label for="global-title-input">Título del Formulario:</label>
                <input type="text" id="global-title-input" class="edit-input" value="Formulario sin Título">
                
                <label for="global-description-input">Descripción:</label>
                <textarea rows="3" id="global-description-input" class="edit-input">Esta es la descripción general del formulario.</textarea>

                <hr style="margin: 20px 0;">
                
                <h3>Diseño y Estilo</h3>

                <label for="logo-url-input">URL del Logo (Opcional):</label>
                <input type="text" id="logo-url-input" class="edit-input" placeholder="Ej: https://miempresa.com/logo.png">
                
                <label for="primary-color-input">Color de Acento (Primario):</label>
                <input type="color" id="primary-color-input" class="edit-input" value="#007bff" style="height: 40px;">

                <label for="background-color-input">Color de Fondo del Lienzo (Body):</label>
                <input type="color" id="background-color-input" class="edit-input" value="#f8f9fa" style="height: 40px;">
                
                <label for="font-family-select">Tipografía Base:</label>
                <select id="font-family-select" class="edit-input">
                    <option value="'Segoe UI', Tahoma, Geneva, Verdana, sans-serif">Segoe UI (Predeterminada)</option>
                    <option value="'Arial', sans-serif">Arial</option>
                    <option value="'Georgia', serif">Georgia</option>
                    <option value="'Verdana', sans-serif">Verdana</option>
                    <option value="'Courier New', monospace">Courier New</option>
                </select>
                
                <hr style="margin: 20px 0;">
                
                <h4>Contenedor del Formulario</h4>
                
                <label for="border-radius-input">Radio del Borde (px):</label>
                <input type="number" id="border-radius-input" class="edit-input" min="0" max="30" value="12">
                
                <label for="shadow-control-select">Profundidad de Sombra:</label>
                <select id="shadow-control-select" class="edit-input">
                    <option value="none">Ninguna</option>
                    <option value="0 0 15px rgba(0, 0, 0, 0.05)">Ligera (Predet.)</option>
                    <option value="0 8px 15px rgba(0, 0, 0, 0.15)">Media</option>
                    <option value="0 15px 25px rgba(0, 0, 0, 0.3)">Profunda</option>
                </select>

                <button id="save-global-config" class="action-btn save-btn">Guardar Configuración Global</button>
            </div>
        </div>
    </div>

<footer class="main-footer">
    <div class="footer-content">
        <p>&copy; 2026 <strong>FlowForm</strong> - Editor de Formularios</p>
        <div class="footer-links">
            <a href="#"><i class="fas fa-book"></i> Documentación</a>
            <a href="#"><i class="fas fa-life-ring"></i> Soporte</a>
            <span class="version-tag">v0.1.0</span>
        </div>
    </div>
</footer>

<script src="public/js/FormFlow/FormFlowScript.js"></script>
</body>
</html>