<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HOME</title>
</head>
<body>
<style>
  .drop-zone {
    width: 200px;
    height: 100px;
    border: 2px dashed #ccc;
    margin: 10px;
    padding: 10px;
  }
  .draggable-item {
    background-color: lightblue;
    padding: 5px;
    cursor: grab;
  }
  
  .dragging {
  /* Reducir la opacidad para indicar que el elemento está siendo arrastrado */
  opacity: 0.6; 
  
  /* Escalarlo ligeramente para dar la impresión de que 'sale' de la pantalla */
  transform: scale(1.05); 
  
  /* Asegurar que el elemento arrastrado se vea encima de todo lo demás */
  z-index: 1000; 
  
  /* Opcional: Agregar una sombra para el efecto de 'flotar' */
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
  
  /* Opcional: Transición suave para los cambios al empezar/terminar el arrastre */
  transition: opacity 0.1s ease-in-out, transform 0.1s ease-in-out, box-shadow 0.1s ease-in-out;
}
</style>

    <h1> <?php echo $content." ".$title; ?></h1>

    <div id="box1" class="drop-zone">Zona 1 (Arrastra aquí)
        <div id="dragItem" class="draggable-item" draggable="true">Arrastrame!</div>
    </div>

    <div id="box2" class="drop-zone">Zona 2 (Suelta aquí)</div>

</body>
<script type="text/javascript">
    // Seleccionar elementos
const dragItem = document.getElementById('dragItem');
const dropZones = document.querySelectorAll('.drop-zone');

// --- EVENTOS DEL ELEMENTO ARRASTRABLE (DRAGGABLE) ---

// 1. Cuando comienza el arrastre
dragItem.addEventListener('dragstart', (e) => {
  // Almacenar el ID del elemento que se está arrastrando
  e.dataTransfer.setData('text/plain', e.target.id);
  // Opcional: Agregar una clase para darle retroalimentación visual al arrastrar
  e.target.classList.add('dragging');
});

// Opcional: Limpiar al finalizar el arrastre (haya sido soltado o no)
dragItem.addEventListener('dragend', (e) => {
  e.target.classList.remove('dragging');
});


// --- EVENTOS DE LA ZONA DE SOLTADO (DROPPABLE) ---

dropZones.forEach(zone => {
  // 2. Permitir la zona de soltado
  zone.addEventListener('dragover', (e) => {
    // PREVENIR COMPORTAMIENTO POR DEFECTO: ¡ESTO ES CRUCIAL!
    e.preventDefault();
  });

  // Opcional: Marcar la zona cuando el elemento entra
  zone.addEventListener('dragenter', (e) => {
    if (e.target.classList.contains('drop-zone')) {
      e.target.style.borderStyle = 'solid';
    }
  });

  // Opcional: Desmarcar la zona cuando el elemento sale
  zone.addEventListener('dragleave', (e) => {
    if (e.target.classList.contains('drop-zone')) {
      e.target.style.borderStyle = 'dashed';
    }
  });

  // 3. Cuando el elemento es soltado
  zone.addEventListener('drop', (e) => {
    // Prevenir el comportamiento por defecto (e.g., abrir el elemento como enlace)
    e.preventDefault();

    // Obtener los datos almacenados (el ID del elemento)
    const data = e.dataTransfer.getData('text/plain');
    const draggedElement = document.getElementById(data);

    // Mover el elemento arrastrado al destino
    e.target.appendChild(draggedElement);

    // Limpiar estilos opcionales
    e.target.style.borderStyle = 'dashed';
  });
});

</script>
</html>