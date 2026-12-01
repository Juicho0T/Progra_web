<?php
// Página completa de los asistentes. Clientes y visitantes ven a Rifi; el equipo ve ambos.
$staff=$u&&in_array($u['rol'],['administrador','especialista'],true);
titulo('ASISTENTES RETROFIX',$staff?'Pregunta. Decide. Avanza.':'Pregunta lo que quieras.',$staff?'Consulta estadísticas de ventas e inventario en lenguaje natural, o prueba el asistente que atiende a los clientes.':'Rifi conoce el catálogo, los planes y el taller. Te describe juegos, te recomienda y te orienta con tu consola.');
?>
<div class="assistant-layout">
<?php if($staff):?><div class="assistant-tabs" role="tablist" aria-label="Elegir asistente"><button type="button" role="tab" aria-selected="true" aria-controls="chat-equipo" data-tab="chat-equipo"><?=$u['rol']==='administrador'?'Estadísticas de ventas':'Mi mesa de trabajo'?><small>Asistente para empleados</small></button><button type="button" role="tab" aria-selected="false" aria-controls="chat-cliente" data-tab="chat-cliente">Atención a clientes<small>Describe productos</small></button></div><?php endif;?>
<div class="assistant-stage"><?php if($staff)echo chat_componente('equipo','chat-equipo');echo chat_componente('cliente','chat-cliente');?></div>
<aside class="assistant-help">
<?php if($staff&&$u['rol']==='administrador'):?>
<section class="card"><p class="eyebrow">PARA EMPLEADOS</p><h3>Estadísticas de ventas.</h3><p>Responde con datos reales de pagos, pedidos e inventario. Entiende periodos: hoy, ayer, esta semana, este mes, mes pasado o “últimos 15 días”.</p><ul class="assistant-examples"><li>¿Cuánto vendimos este mes?</li><li>Top 5 más vendidos</li><li>Ventas por día de los últimos 30 días</li><li>Compara con el mes pasado</li><li>¿Qué está agotado?</li><li>¿Qué preguntan los clientes?</li></ul></section>
<?php elseif($staff):?>
<section class="card"><p class="eyebrow">PARA ESPECIALISTAS</p><h3>Tu cola de trabajo.</h3><p>Consulta tus reparaciones asignadas por etapa y tus próximas citas.</p><ul class="assistant-examples"><li>Mis trabajos pendientes</li><li>Próximas citas</li><li>RF-00001</li></ul></section>
<?php endif;?>
<section class="card"><p class="eyebrow">PARA CLIENTES</p><h3>Describe productos.</h3><p>Precio, condición, existencias y género de cada juego; planes Xbox y PlayStation; orientación sobre fallas<?=$u&&$u['rol']==='cliente'?' y el estado de tus reparaciones':''?>.</p><ul class="assistant-examples"><li>Háblame de Gran Turismo 7</li><li>Juegos de Switch de menos de $900</li><li>Recomiéndame algo de aventura</li><li>Mi control tiene drift</li></ul></section>
<p class="fineprint">Los asistentes funcionan en el propio servidor, sin servicios externos de IA. Interpretan tu pregunta con reglas y consultan la base de datos en tiempo real.</p>
</aside></div>
