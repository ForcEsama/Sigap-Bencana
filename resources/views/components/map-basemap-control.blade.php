<style>
    .sigap-basemap-control {
        display: flex;
        overflow: hidden;
        border: 1px solid #e8d5d2;
        border-radius: 10px;
        background: #fff;
        box-shadow: 0 1px 5px #0003;
    }

    .sigap-basemap-control button {
        display: inline-flex;
        min-height: 42px;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 0 12px;
        color: #333;
        font: 500 12px Poppins, sans-serif;
        white-space: nowrap;
        cursor: pointer;
        transition: background-color 160ms ease, color 160ms ease;
    }

    .sigap-basemap-control button + button {
        border-left: 1px solid #e8d5d2;
    }

    .sigap-basemap-control button[aria-pressed="true"] {
        background: #d50032;
        color: #fff;
    }

    .sigap-basemap-control button:focus-visible {
        position: relative;
        z-index: 1;
        outline: 2px solid #8f0021;
        outline-offset: -3px;
    }

    @media (max-width: 480px) {
        .sigap-basemap-control button {
            min-height: 40px;
            gap: 5px;
            padding: 0 9px;
            font-size: 11px;
        }
    }
</style>
<script>
    window.attachSigapBasemapControl = function (map, defaultLayer) {
        const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: 'Tiles &copy; Esri, Maxar, Earthstar Geographics, and the GIS User Community',
        });

        const control = L.control({ position: 'topright' });
        control.onAdd = function () {
            const container = L.DomUtil.create('div', 'sigap-basemap-control');
            container.setAttribute('role', 'group');
            container.setAttribute('aria-label', 'Pilihan tampilan peta');

            const options = [
                { id: 'default', label: 'Default', icon: 'fa-map' },
                { id: 'satellite', label: 'Satelit', icon: 'fa-satellite' },
            ];
            const buttons = new Map();

            options.forEach((option) => {
                const button = L.DomUtil.create('button', '', container);
                button.type = 'button';
                button.setAttribute('aria-label', `Tampilkan basemap ${option.label}`);
                button.setAttribute('aria-pressed', String(option.id === 'default'));
                button.innerHTML = `<i class="fa-solid ${option.icon}" aria-hidden="true"></i><span>${option.label}</span>`;
                buttons.set(option.id, button);
                L.DomEvent.on(button, 'click', L.DomEvent.stopPropagation);
                L.DomEvent.on(button, 'click', L.DomEvent.preventDefault);
                L.DomEvent.on(button, 'click', () => {
                    const nextLayer = option.id === 'satellite' ? satelliteLayer : defaultLayer;
                    [defaultLayer, satelliteLayer].forEach((layer) => {
                        if (map.hasLayer(layer) && layer !== nextLayer) {
                            map.removeLayer(layer);
                        }
                    });
                    if (!map.hasLayer(nextLayer)) {
                        nextLayer.addTo(map);
                    }
                    buttons.forEach((item, id) => {
                        item.setAttribute('aria-pressed', String(id === option.id));
                    });
                    window.setTimeout(() => map.invalidateSize({ pan: false }), 180);
                });
            });

            L.DomEvent.disableClickPropagation(container);
            L.DomEvent.disableScrollPropagation(container);

            return container;
        };

        control.addTo(map);

        return { defaultLayer, satelliteLayer };
    };
</script>
