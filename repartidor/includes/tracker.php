<!-- 
    Tracker GPS en Tiempo Real
    Este script se incluye en todas las páginas del repartidor para enviar
    su ubicación periódicamente al servidor.
-->
<script>
    (function () {
        'use strict';

        // Configuración
        const INTERVALO_SEGUNDOS = 30;
        const API_URL = '../api/actualizar_ubicacion.php';

        // Variables de estado
        let watchId = null;
        let ultimaUbicacion = null;
        let enviando = false;

        // Verificar soporte de geolocalización
        if (!navigator.geolocation) {
            console.warn('[Tracker] Geolocalización no soportada');
            return;
        }

        // Opciones de geolocalización
        const geoOptions = {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 30000
        };

        // Función para enviar ubicación al servidor
        async function enviarUbicacion(position) {
            if (enviando) return;

            const data = {
                lat: position.coords.latitude,
                lon: position.coords.longitude,
                precision: position.coords.accuracy,
                velocidad: position.coords.speed,
                heading: position.coords.heading
            };

            // Solo enviar si hay cambio significativo (más de 10 metros)
            if (ultimaUbicacion) {
                const distancia = calcularDistancia(
                    ultimaUbicacion.lat, ultimaUbicacion.lon,
                    data.lat, data.lon
                );
                if (distancia < 10) {
                    console.log('[Tracker] Sin cambio significativo de posición');
                    return;
                }
            }

            enviando = true;

            try {
                const response = await fetch(API_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                });

                const result = await response.json();

                if (result.success) {
                    console.log('[Tracker] Ubicación enviada:', data.lat.toFixed(6), data.lon.toFixed(6));
                    ultimaUbicacion = data;
                    actualizarIndicador(true);
                } else {
                    console.warn('[Tracker] Error:', result.message);
                    actualizarIndicador(false);
                }
            } catch (error) {
                console.error('[Tracker] Error de red:', error);
                actualizarIndicador(false);
            } finally {
                enviando = false;
            }
        }

        // Calcular distancia entre dos puntos (Haversine simplificado)
        function calcularDistancia(lat1, lon1, lat2, lon2) {
            const R = 6371000; // Radio de la Tierra en metros
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                Math.sin(dLon / 2) * Math.sin(dLon / 2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            return R * c;
        }

        // Actualizar indicador visual (opcional)
        function actualizarIndicador(conectado) {
            const indicador = document.getElementById('gps-status');
            if (indicador) {
                indicador.className = conectado ? 'gps-online' : 'gps-offline';
                indicador.title = conectado ? 'GPS Activo' : 'GPS Desconectado';
            }
        }

        // Manejar errores de geolocalización
        function manejarError(error) {
            console.warn('[Tracker] Error GPS:', error.message);
            actualizarIndicador(false);
        }

        // Iniciar tracking
        function iniciarTracking() {
            console.log('[Tracker] Iniciando tracking GPS cada', INTERVALO_SEGUNDOS, 'segundos');

            // Obtener ubicación inicial
            navigator.geolocation.getCurrentPosition(enviarUbicacion, manejarError, geoOptions);

            // Configurar intervalo periódico
            setInterval(function () {
                navigator.geolocation.getCurrentPosition(enviarUbicacion, manejarError, geoOptions);
            }, INTERVALO_SEGUNDOS * 1000);
        }

        // Iniciar cuando el DOM esté listo
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', iniciarTracking);
        } else {
            iniciarTracking();
        }

    })();
</script>

<!-- Indicador visual de estado GPS (opcional) -->
<style>
    #gps-status {
        position: fixed;
        bottom: 20px;
        right: 20px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        z-index: 9999;
        box-shadow: 0 0 5px rgba(0, 0, 0, 0.3);
    }

    .gps-online {
        background-color: #10b981;
        animation: pulse 2s infinite;
    }

    .gps-offline {
        background-color: #ef4444;
    }

    @keyframes pulse {

        0%,
        100% {
            opacity: 1;
        }

        50% {
            opacity: 0.5;
        }
    }
</style>
<div id="gps-status" class="gps-offline" title="GPS Iniciando..."></div>