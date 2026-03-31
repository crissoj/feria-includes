<footer class="bg-white border-top py-5 mt-auto">
    <div class="container text-center">
        <div class="mb-3">
            <span class="text-primary fw-bold"><i class="fas fa-shopping-basket"></i> FERIA</span>PRO
        </div>
        <p class="text-muted small mb-0">&copy; <?= date('Y') ?> Sistema de Gestión de Ferias Urbanas. Trelew, Chubut.</p>
        <div class="mt-2">
            <a href="#" class="text-muted small me-3 text-decoration-none">Términos</a>
            <a href="#" class="text-muted small me-3 text-decoration-none">Privacidad</a>
            <a href="#" class="text-muted small text-decoration-none">Ayuda</a>
        </div>
    </div>
</footer>

<div id="bolsa-flotante">
    <div class="bolsa-info shadow-lg animate__animated animate__fadeInUp" >
        <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
            <h6 class="fw-bold mb-0">Tu Bolsa de Feria</h6>
            <button type="button" class="btn-close small" style="font-size: 10px;" onclick="$('.bolsa-info').fadeOut()"></button>
        </div>
        
        <div id="bolsa-contenido" style="max-height: 300px; overflow-y: auto;">
            </div>
        
        <div class="mt-3">
            <button onclick="intentarFinalizar()" class="btn btn-primary btn-sm w-100 rounded-pill fw-bold py-2 shadow-sm">
    FINALIZAR COMPRA <i class="fas fa-chevron-right ms-1"></i>
</button>
        </div>
    </div>

    <div class="bolsa-badge shadow-lg" onclick="$('.bolsa-info').fadeToggle()">
        <i class="fas fa-shopping-basket"></i>
        <span id="bolsa-count" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger shadow" style="font-size: 12px; display:none; border: 2px solid white;">0</span>
    </div>
</div>

<style>
/* CSS para que flote de verdad */
#bolsa-flotante {
    position: fixed;
    bottom: 25px;
    right: 25px;
    z-index: 1050; /* Por encima de casi todo */
}

.bolsa-badge {
    width: 60px;
    height: 60px;
    background: #6366f1; /* Tu color primario */
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
}

.bolsa-badge:hover {
    transform: scale(1.1) rotate(-5deg);
    background: #4f46e5;
}

.bolsa-info {
    position: absolute;
    bottom: 75px;
    right: 0;
    width: 300px;
    background: white;
    border-radius: 20px;
    padding: 20px;
    border: 1px solid rgba(0,0,0,0.05);
}

/* Efecto dorado para el descuento */
.descuento-ready {
    background: linear-gradient(45deg, #f59e0b, #fbbf24) !important;
    animation: pulse-gold 2s infinite;
}

#bolsa-count {
    background: #ef4444; /* Rojo vibrante */
    color: white;
    border: 2px solid white;
    font-weight: bold;
    min-width: 22px;
    height: 22px;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* Animación de entrada para los items nuevos */
#bolsa-contenido .d-flex {
    animation: fadeInRight 0.3s ease;
}

@keyframes pulse-gold {
    0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.4); }
    70% { box-shadow: 0 0 0 15px rgba(245, 158, 11, 0); }
    100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
}

/* Estilo Toast Premium */
.toast-premium {
    background: white;
    border-left: 5px solid #f59e0b;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}
/* Agrega esto a tu bloque de <style> */
.bolsa-badge.actualizando {
    background: #22c55e !important; /* Cambia a verde un segundo */
    transform: scale(1.2);
}

#bolsa-contenido::-webkit-scrollbar {
    width: 4px;
}
#bolsa-contenido::-webkit-scrollbar-thumb {
    background: #6366f1;
    border-radius: 10px;
}

</style>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
/**
 * Lógica de la Bolsa de Feria
 */
function validarAntesDeAgregar(idProducto, nombreProducto) {
    // PHP inyecta el estado de la sesión aquí
    const usuarioValidado = <?= isset($_SESSION['user_validado']) && $_SESSION['user_validado'] == true ? 'true' : 'false' ?>;

    if (usuarioValidado) {
        sumarAlBolson(idProducto);
    } else {
        // Guardamos el producto por si queremos agregarlo auto tras el login
        window.productoPendiente = idProducto; 
        
        // Seteamos el nombre en el modal para que sea personalizado
        if(document.getElementById('modalMensaje')) {
            document.getElementById('modalMensaje').innerText = `Para sumar "${nombreProducto}" a tu bolsa, primero necesitamos validar tu identidad.`;
        }
        
        const modalIdentidad = new bootstrap.Modal(document.getElementById('modalRegistroIdentidad'));
        modalIdentidad.show();
    }
}
    
function actualizarBolsa() {
    $.get('<?= BASE_URL ?>ajax/fetch_bolsa.php', function(data) {
        if(!data.empty) {
            // Mostramos el contenedor principal si estaba oculto
            $('#bolsa-flotante').fadeIn();
            
            // Inyectamos el HTML que genera el PHP (nombres, cantidades, precios)
            $('#bolsa-contenido').html(data.html); 
            
            // Actualizamos el contador rojo
            $('#bolsa-count').text(data.count).show();
            
            // Si llegamos a los 3 productos, activamos el brillo dorado
            if(data.desc_activo) {
                $('.bolsa-badge').addClass('descuento-ready');
                // Si es la primera vez que se activa el descuento, lanzamos el aviso
                if(!sessionStorage.getItem('aviso_desc_visto')) {
                    lanzarAvisoPremium();
                    sessionStorage.setItem('aviso_desc_visto', 'true');
                }
            } else {
                $('.bolsa-badge').removeClass('descuento-ready');
            }
        } else {
            // Si la bolsa está vacía, la ocultamos completamente
            $('#bolsa-flotante').fadeOut();
            $('#bolsa-count').hide();
        }
    }, 'json');
}

function vaciarBolsa() {
    $.post('<?= BASE_URL ?>ajax/bolson_handler.php', { action: 'vaciar' }, function() {
        $('.bolsa-info').fadeOut();
        sessionStorage.removeItem('aviso_desc_visto');
        actualizarBolsa();
    });
}

function lanzarAvisoPremium() {
    const toastHTML = `
        <div class="toast-container position-fixed top-0 start-50 translate-middle-x p-3" style="z-index: 2000">
            <div class="toast show toast-premium animate__animated animate__slideInDown">
                <div class="toast-body d-flex align-items-center">
                    <i class="fas fa-crown text-warning me-3 fs-4"></i>
                    <div>
                        <span class="d-block fw-bold">¡Beneficio de Feria Activado!</span>
                        <small class="text-muted">Se aplicó un 10% OFF por tu combo.</small>
                    </div>
                </div>
            </div>
        </div>
    `;
    $('body').append(toastHTML);
    setTimeout(() => { 
        $('.toast-premium').parent().fadeOut(function(){ $(this).remove(); }); 
    }, 4500);
}

function sumarAlBolson(id, redireccionar = false) {
    $.ajax({
        url: '<?= BASE_URL ?>ajax/bolson_handler.php',
        method: 'POST',
        data: { action: 'agregar', id_prod: id },
        // IMPORTANTE: Aseguramos que interprete la respuesta como JSON
        dataType: 'json', 
        success: function(respuesta) {
            // Si hay error de puesto diferente, mostramos el Swal que ya tenías
            if (respuesta.status === 'error' && respuesta.message === 'puesto_diferente') {
                Swal.fire({
                    title: '¡Bolsa Ocupada!',
                    text: 'Tu bolsa ya tiene productos de ' + respuesta.puesto_actual + '. ¿Querés vaciarla?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, vaciar y agregar',
                    cancelButtonText: 'Mantener anterior',
                    confirmButtonColor: '#6366f1'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.post('<?= BASE_URL ?>ajax/bolson_handler.php', { action: 'vaciar' }, function() {
                            sumarAlBolson(id, redireccionar);
                        });
                    }
                });
            } 
            // SI TODO SALE BIEN:
            else if (respuesta.status === 'success') {
                // 1. REFRESCAMOS EL CONTENIDO SIN RECARGAR
                actualizarBolsa(); 
                
                // 2. EFECTO VISUAL: Hacemos que la bolsa "salte" para avisar
                $('.bolsa-badge').addClass('animate__animated animate__tada');
                setTimeout(() => { 
                    $('.bolsa-badge').removeClass('animate__animated animate__tada'); 
                }, 1000);

                // 3. AUTO-DESPLIEGUE: Mostramos la info de la bolsa automáticamente
                if(!redireccionar) {
                    $('.bolsa-info').fadeIn();
                } else {
                    window.location.href = '<?= BASE_URL ?>confirmar_trato.php';
                }
            }
        },
        error: function(err) {
            console.error("Error en la comunicación con el servidor");
        }
    });
}

$(document).ready(function() {
    actualizarBolsa();
});

/**
 * Calcula y muestra un rango de precio borroso
 * @param {number} precioReal - El precio real del producto
 * @param {string} plan - 'inicial' (+/- 40%) o 'impulso' (+/- 20%)
 * @returns {string} - El rango formateado: "$X.XXX - $Y.YYY"
 */
function generarPrecioBorroso(precioReal, plan) {
    let porcentaje = (plan === 'impulso') ? 0.20 : 0.40;
    
    let min = Math.floor(precioReal * (1 - porcentaje));
    let max = Math.ceil(precioReal * (1 + porcentaje));

    // Formatear a moneda local (Argentina)
    const fmt = new Intl.NumberFormat('es-AR', {
        style: 'currency',
        currency: 'ARS',
        minimumFractionDigits: 0
    });

    return `${fmt.format(min)} - ${fmt.format(max)}`;
}


function intentarFinalizar() {
    // Consultamos al servidor el estado real
    $.get('ajax/check_status.php', function(data) {
        if (data.validado) {
            // Caso A: Ya está validado, vamos al cierre
            window.location.href = 'confirmar_trato.php';
        } else {
            // Caso B: No está validado, MOSTRAR EL POPUP LINDO
            const myModal = new bootstrap.Modal(document.getElementById('modalRegistroIdentidad'));
            myModal.show();
        }
    }, 'json');
}

// Función para chequear si el Webhook ya recibió el mensaje
function iniciarChequeoValidacion() {
    // Mostramos un mensaje de "Esperando..." en el modal para dar feedback
    $('#modalMensaje').html('<i class="fas fa-spinner fa-spin me-2"></i> Esperando confirmación de WhatsApp...');

    const chequeo = setInterval(function() {
        $.get('<?= BASE_URL ?>ajax/check_status.php', function(data) {
            if (data.validado) {
                clearInterval(chequeo);
                
                // Efecto de éxito antes de recargar
                $('#modalMensaje').html('<span class="text-success fw-bold"><i class="fas fa-check-circle me-2"></i> ¡Identidad Validada!</span>');
                
                setTimeout(() => {
                    location.reload(); // Recarga para que aparezcan los precios reales
                }, 1500);
            }
        }, 'json');
    }, 3000); // Cada 3 segundos
}


</script>


</body>
</html>