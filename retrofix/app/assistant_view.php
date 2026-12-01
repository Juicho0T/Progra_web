<?php
// Página del asistente. Clientes y visitantes usan el asistente de la tienda; el equipo puede alternar entre ambos.
$staff=$u&&in_array($u['rol'],['administrador','especialista'],true);
?>
<section class="assistant-page">
<div class="assistant-top"><header class="assistant-header"><h1>Asistente</h1><p><?=$staff?'Consulta ventas, inventario y el estado del taller con preguntas sencillas.':'Pregunta por juegos, precios, planes o tu reparación.'?></p></header>
<?php if($staff):?><div class="assistant-switch" role="tablist" aria-label="Elegir asistente"><button type="button" role="tab" aria-selected="true" aria-controls="chat-equipo" data-tab="chat-equipo"><?=$u['rol']==='administrador'?'Ventas y taller':'Mi trabajo'?></button><button type="button" role="tab" aria-selected="false" aria-controls="chat-cliente" data-tab="chat-cliente">Vista de clientes</button></div><?php endif;?></div>
<div class="assistant-stage"><?php if($staff)echo chat_componente('equipo','chat-equipo');echo chat_componente('cliente','chat-cliente');?></div>
<p class="assistant-note">Funciona en este servidor con los datos de la tienda. Los pagos son simulados; no compartas contraseñas.</p>
</section>
