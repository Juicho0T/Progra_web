<?php
/** Íconos de línea del sitio (SVG en el marcado, trazo uniforme; compatibles con la CSP). */
function icono(string $n,string $clase='icon'): string {
 $d=['flecha'=>'<path d="M7 17 17 7M8 7h9v9"/>','flecha-der'=>'<path d="M5 12h14M13 6l6 6-6 6"/>','chevron'=>'<path d="m9 6 6 6-6 6"/>','vacio'=>'<path d="M3 13h5l1.5 3h5L16 13h5"/><path d="M5.5 6.5 3 13v5a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-5l-2.5-6.5A2 2 0 0 0 16.6 5H7.4a2 2 0 0 0-1.9 1.5z"/>'][$n]??'';
 return '<svg class="'.e($clase).'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'.$d.'</svg>';
}
function boton(string $text,string $url,string $class=''): string {return '<a class="button '.e($class).'" href="'.e($url).'">'.e($text).'</a>';}
/** Encabezado de página. El primer parámetro se conserva por compatibilidad, pero ya no se muestra: el título habla por sí mismo. */
function titulo(string $eyebrow,string $title,string $description=''): void {echo '<div class="page-heading"><h1>'.e($title).'</h1><p>'.e($description).'</p></div>';}
function badge(string $state): string {return '<span class="badge state-'.e($state).'">'.e(etiqueta($state)).'</span>';}
function iniciar_form(string $accion,array $hidden=[],bool $file=false): void {
 echo '<form method="post" class="form"'.($file?' enctype="multipart/form-data"':'').'>'.campo_csrf().'<input type="hidden" name="accion" value="'.e($accion).'">';
 foreach($hidden as $k=>$v)echo '<input type="hidden" name="'.e($k).'" value="'.e($v).'">';
}
function fin_form(string $label,string $class=''): void {echo '<button class="button '.e($class).'" type="submit">'.e($label).'</button></form>';}
function campo(string $name,string $label,$value='',string $type='text',bool $required=true,string $extra=''): void {
 if($_SERVER['REQUEST_METHOD']==='POST'&&!in_array($type,['password','file'],true))$value=$_POST[$name]??$value;
 echo '<label>'.e($label);$req=$required?' required':'';
 if($type==='textarea')echo '<textarea name="'.e($name).'" rows="4"'.$req.' '.$extra.'>'.e($value).'</textarea>';
 else echo '<input name="'.e($name).'" type="'.e($type).'"'.($type!=='file'?' value="'.e($value).'"':'').$req.' '.$extra.'>';
 echo '</label>';
}
function select_campo(string $name,string $label,array $options,$value=''): void {if($_SERVER['REQUEST_METHOD']==='POST')$value=$_POST[$name]??$value;echo '<label>'.e($label).'<select name="'.e($name).'" required>';foreach($options as $k=>$v)echo '<option value="'.e($k).'"'.((string)$k===(string)$value?' selected':'').'>'.e($v).'</option>';echo '</select></label>';}
function check(string $name,string $label,bool $checked): void {echo '<label class="check"><input type="checkbox" name="'.e($name).'" value="1"'.($checked?' checked':'').'>'.e($label).'</label>';}
function vacio(string $title,string $text): void {echo '<div class="empty"><span class="empty-symbol">'.icono('vacio').'</span><h3>'.e($title).'</h3><p>'.e($text).'</p></div>';}
function folio(string $tipo,int $id): string {return ['reparacion'=>'RF','pedido'=>'PV','suscripcion'=>'SU','oferta'=>'OF'][$tipo].'-'.str_pad((string)$id,5,'0',STR_PAD_LEFT);}
/** Ruta pública de la portada real de un juego (assets/images/juegos/<SKU>.jpg|png|webp) o null si no tiene. */
function portada_url(array $g): ?string {
 $sku=preg_replace('/[^A-Za-z0-9_-]/','',(string)($g['sku']??''));if($sku==='')return null;
 foreach(['jpg','png','webp'] as $ext){$rel='assets/images/juegos/'.$sku.'.'.$ext;$abs=__DIR__.'/../'.$rel;if(is_file($abs))return $rel.'?v='.filemtime($abs);}
 return null;
}
function arte_juego(array $g): string {$img=portada_url($g);$pc=plat_clase((string)($g['plataforma']??''));if($img)return '<div class="game-art has-cover '.$pc.'"><img src="'.e($img).'" alt="Portada de '.e($g['titulo']).'" loading="lazy" decoding="async"></div>';return '<div class="game-art art-'.e($g['arte']).' '.$pc.'" aria-hidden="true"><div class="orbit"></div><div class="landscape"></div><span>'.e($g['plataforma']).'</span><strong>'.e($g['titulo']).'</strong><small>RETROFIX / SELECCIÓN</small></div>';}
function mando(string $class=''): string {return '<div class="controller-scene '.e($class).'" aria-hidden="true"><div class="controller"><div class="controller-top"></div><div class="dpad"></div><div class="stick stick-left"></div><div class="stick stick-right"></div><div class="face-buttons"><i></i><i></i><i></i><i></i></div><div class="controller-light"></div></div><div class="controller-shadow"></div></div>';}
function lista_operaciones(string $tipo,array $rows): void {if(!$rows){vacio('Aquí empieza tu siguiente paso.','Cuando registres una operación, podrás seguirla desde este espacio.');return;}echo '<div class="record-list">';foreach($rows as $r){$title=$r['titulo']??$r['nombre']??$r['servicio']??'Operación';echo '<a class="record" href="'.e(ruta('detalle',['tipo'=>$tipo,'id'=>$r['id']])).'"><div><small>'.e(folio($tipo,(int)$r['id'])).' · '.e(date('d/m/Y',strtotime($r['creado']))).'</small><h3>'.e($title).'</h3></div><div>'.badge($r['estado']).'<span class="chevron">'.icono('chevron').'</span></div></a>';}echo '</div>';}
function listar_usuario(string $tipo): array {$u=usuario();$tabla=['reparacion'=>'rf_repairs','pedido'=>'rf_orders','suscripcion'=>'rf_subscriptions','oferta'=>'rf_offers'][$tipo];$where='1=1';$params=[];if($u['rol']==='cliente'){$where='cliente_id=?';$params=[$u['id']];}elseif($u['rol']==='especialista'){$where='tecnico_id=?';$params=[$u['id']];}return filas("SELECT * FROM $tabla WHERE $where ORDER BY id DESC",$params);}
/** Iconos de línea para el chat (SVG en el propio marcado; compatible con la CSP). */
function chat_icono(string $n): string {
 $d=['enviar'=>'<path d="M12 19V5M5 12l7-7 7 7"/>','reiniciar'=>'<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>','cerrar'=>'<path d="M18 6 6 18M6 6l12 12"/>','chat'=>'<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/>'][$n]??'';
 return '<svg class="chat-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'.$d.'</svg>';
}
/** Componente de conversación. Lo inicializa assets/js/chatbot.js; no usa estilos ni scripts en línea. */
function chat_componente(string $bot,string $id): string {
 [$nombre,$sub]=$bot==='equipo'?['Asistente del equipo','Ventas, inventario y taller']:['Asistente RetroFix','Juegos, planes y reparaciones'];
 $placeholder=$bot==='equipo'?'Pregunta por ventas, inventario o el taller':'Escribe tu pregunta';
 return '<div class="chat" id="'.e($id).'" data-chat data-bot="'.e($bot).'" data-csrf="'.e(csrf()).'" data-endpoint="'.e(ruta('chat_api')).'">'
 .'<header class="chat-head"><div class="chat-title"><strong>'.e($nombre).'</strong><small data-chat-subtitle>'.e($sub).'</small></div>'
 .'<button type="button" class="chat-icon" data-chat-reset title="Nueva conversación" aria-label="Nueva conversación">'.chat_icono('reiniciar').'</button>'
 .'<button type="button" class="chat-icon" data-chat-close title="Cerrar" aria-label="Cerrar asistente">'.chat_icono('cerrar').'</button></header>'
 .'<div class="chat-log" role="log" aria-live="polite" aria-label="Conversación"></div>'
 .'<div class="chat-chips" aria-label="Sugerencias"></div>'
 .'<form class="chat-form" autocomplete="off"><label class="sr-only" for="'.e($id).'-msg">Escribe tu pregunta</label><input id="'.e($id).'-msg" name="mensaje" maxlength="400" placeholder="'.e($placeholder).'" required><button type="submit" aria-label="Enviar" disabled>'.chat_icono('enviar').'</button></form>'
 .'</div>';
}

/** Clase de color según la plataforma (fondo de la tarjeta del juego). */
function plat_clase(string $plataforma): string {
 $p=mb_strtolower($plataforma);
 return str_contains($p,'xbox')?'plat-xbox':(str_contains($p,'nintendo')||str_contains($p,'switch')?'plat-nintendo':(str_contains($p,'ps')||str_contains($p,'playstation')?'plat-ps':'plat-otra'));
}
/** Stickers propios de RetroFix: figuras planas con contorno negro, dibujadas aquí (sin recursos externos). */
function sticker(string $tipo,string $clase=''): string {
 $f=[
  'control'=>'<path d="M14 20h36c8 0 12 6 13 14l1 10c1 7-6 10-10 5l-6-7H16l-6 7c-4 5-11 2-10-5l1-10c1-8 5-14 13-14z" fill="#5c4ade"/><path d="M17 29v9M12.5 33.5h9" stroke="#fff" stroke-width="3.4"/><circle cx="44" cy="30" r="3" fill="#ffd731"/><circle cx="50" cy="36" r="3" fill="#55db9c"/>',
  'moneda'=>'<circle cx="32" cy="32" r="26" fill="#ffd731"/><circle cx="32" cy="32" r="19" fill="none"/><path d="m32 20 3.6 7.6 8.2 1-6 5.7 1.5 8.2L32 38.6l-7.3 3.9 1.5-8.2-6-5.7 8.2-1z" fill="#fff"/>',
  'llave'=>'<path d="M41 8a14 14 0 0 0-13 19L9 46a5 5 0 0 0 7 7l19-19A14 14 0 0 0 54 21l-8 8-8-2-2-8 8-8a14 14 0 0 0-3-3z" fill="#fb4903"/>',
  'cartucho'=>'<path d="M12 8h40v40l-6 8H18l-6-8z" fill="#e9ccff"/><rect x="19" y="15" width="26" height="20" rx="3" fill="#fff"/><path d="M24 48v6M30 48v6M36 48v6M42 48v6" stroke="#000" stroke-width="2.4"/>',
  'estrella'=>'<path d="m32 5 7.6 16.4 17.9 2.1-13.2 12.3 3.5 17.7L32 44.6 16.2 53.5l3.5-17.7L6.5 23.5l17.9-2.1z" fill="#55db9c"/>',
  'corazon'=>'<path d="M32 55S7 40 7 23c0-8 6-14 13-14 5 0 9 3 12 7 3-4 7-7 12-7 7 0 13 6 13 14 0 17-25 32-25 32z" fill="#fb4903"/>',
 ][$tipo]??'';
 return '<svg class="sticker sticker-'.e($tipo).' '.e($clase).'" viewBox="0 0 64 64" aria-hidden="true" focusable="false"><g stroke="#000" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round">'.$f.'</g></svg>';
}
/** Cinta azul "inflada": tres trazos planos (sombra, cuerpo y brillo) que se dibujan al cargar. */
function cinta(string $clase=''): string {
 $d='M-60 330 C 160 120, 360 120, 520 300 S 880 520, 1040 300 S 1360 80, 1520 260';
 return '<svg class="cinta '.e($clase).'" viewBox="0 0 1460 520" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path class="cinta-sombra" d="'.$d.'" pathLength="1"/><path class="cinta-cuerpo" d="'.$d.'" pathLength="1"/><path class="cinta-brillo" d="'.$d.'" pathLength="1"/></svg>';
}

/** Logo de un servicio de suscripción dentro de un sticker blanco con contorno. */
function logo_servicio(string $plataforma,string $clase=''): string {
 $src=servicio_logo($plataforma);
 if(!$src)return '<span class="svc-logo is-text '.e($clase).'">'.e(mb_strtoupper(mb_substr($plataforma,0,2))).'</span>';
 return '<span class="svc-logo '.e($clase).'"><img src="'.e($src).'" alt="Logo de '.e($plataforma).'" width="40" height="40" loading="lazy" decoding="async"></span>';
}
