/**
 * Mapas del sistema (Leaflet + OpenStreetMap).
 *
 * Registra dos componentes de Alpine:
 *  - selectorMapa:     marca un punto en el formulario de propiedades.
 *                      Vista: resources/views/filament/selector-mapa.blade.php
 *  - mapaPropiedades:  muestra uno o varios puntos en la ficha y en "Mapa".
 *                      Vista: resources/views/filament/mapa.blade.php
 */
(() => {
    // Vista inicial cuando aún no hay un punto: Santiago de Chile.
    const CENTRO = [-33.4489, -70.6693];
    const ZOOM_INICIAL = 11;
    const ZOOM_PUNTO = 16;

    /** Crea el mapa base. Con el dedo exige dos dedos para no bloquear el desplazamiento de la página. */
    function crearMapa(elemento) {
        const tactil = window.matchMedia('(pointer: coarse)').matches;
        const mapa = L.map(elemento, { scrollWheelZoom: false, dragging: !tactil, touchZoom: true });

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        }).addTo(mapa);

        // Recalcula el tamaño si el contenedor cambia (menú lateral, giro del teléfono).
        const observador = new ResizeObserver(() => mapa.invalidateSize());
        observador.observe(elemento);
        mapa.on('unload', () => observador.disconnect());

        return mapa;
    }

    /** Convierte a número; devuelve null si está vacío o fuera de rango. */
    function numero(valor, limite) {
        if (valor === null || valor === undefined || valor === '') return null;
        const n = Number(valor);
        return Number.isFinite(n) && Math.abs(n) <= limite ? n : null;
    }

    /** Ventana del marcador. Usa textContent para que un título no pueda inyectar HTML. */
    function ventana(punto) {
        const caja = document.createElement('div');
        caja.className = 'ci-ventana';
        for (const [etiqueta, texto] of [['strong', punto.titulo], ['span', punto.detalle], ['span', punto.direccion]]) {
            const linea = document.createElement(etiqueta);
            linea.textContent = texto;
            caja.append(linea);
        }
        if (punto.enlace) {
            const enlace = document.createElement('a');
            enlace.href = punto.enlace;
            enlace.textContent = 'Ver propiedad';
            caja.append(enlace);
        }
        return caja;
    }

    document.addEventListener('alpine:init', () => {
        // El mapa y el marcador quedan fuera de los datos de Alpine: Leaflet
        // falla si Alpine los envuelve en un Proxy.
        Alpine.data('selectorMapa', ({ latitud, longitud }) => {
            let mapa = null;
            let marcador = null;

            return {
                latitud,
                longitud,
                ubicando: false,
                error: '',

                init() {
                    mapa = crearMapa(this.$refs.mapa);
                    mapa.setView(CENTRO, ZOOM_INICIAL);
                    mapa.on('click', (e) => this.guardar(e.latlng.lat, e.latlng.lng));
                    this.dibujar(true);
                    this.$watch('latitud', () => this.dibujar(true));
                    this.$watch('longitud', () => this.dibujar(true));
                },

                destroy() {
                    mapa?.remove();
                },

                tienePunto() {
                    return numero(this.latitud, 90) !== null && numero(this.longitud, 180) !== null;
                },

                guardar(lat, lng) {
                    this.error = '';
                    this.latitud = Number(lat.toFixed(7));
                    this.longitud = Number(lng.toFixed(7));
                },

                quitar() {
                    this.latitud = null;
                    this.longitud = null;
                },

                dibujar(centrar) {
                    if (!this.tienePunto()) {
                        marcador?.remove();
                        marcador = null;
                        return;
                    }
                    const punto = [Number(this.latitud), Number(this.longitud)];
                    if (!marcador) {
                        marcador = L.marker(punto, { draggable: true }).addTo(mapa);
                        marcador.on('dragend', () => {
                            const p = marcador.getLatLng();
                            this.guardar(p.lat, p.lng);
                        });
                    } else {
                        marcador.setLatLng(punto);
                    }
                    if (centrar) mapa.setView(punto, Math.max(mapa.getZoom(), ZOOM_PUNTO));
                },

                /** GPS del teléfono. El navegador solo lo permite en sitios con https. */
                usarMiUbicacion() {
                    if (!navigator.geolocation || !window.isSecureContext) {
                        this.error = 'Tu navegador no permite obtener la ubicación en este sitio.';
                        return;
                    }
                    this.ubicando = true;
                    navigator.geolocation.getCurrentPosition(
                        (p) => {
                            this.ubicando = false;
                            this.guardar(p.coords.latitude, p.coords.longitude);
                        },
                        () => {
                            this.ubicando = false;
                            this.error = 'No pudimos obtener tu ubicación. Revisa el permiso del navegador.';
                        },
                        { enableHighAccuracy: true, timeout: 10000 },
                    );
                },
            };
        });

        Alpine.data('mapaPropiedades', ({ puntos }) => {
            let mapa = null;

            return {
                init() {
                    mapa = crearMapa(this.$refs.mapa);
                    const marcadores = puntos.map((p) => L.marker([p.latitud, p.longitud]).bindPopup(ventana(p)));
                    const grupo = L.featureGroup(marcadores).addTo(mapa);
                    mapa.fitBounds(grupo.getBounds(), { padding: [40, 40], maxZoom: ZOOM_PUNTO });
                },
                destroy() {
                    mapa?.remove();
                },
            };
        });
    });
})();
