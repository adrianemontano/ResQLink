import {
    addLocalMapControls, createLocalMap, escapeHtml, featureBounds, featureName,
    loadGeoJson, loadLocalMapDatasets, maplibregl, radiusPolygon,
} from './map/local-map';

// Marker colours come from the shared --status-* CSS tokens so the map,
// badges, legends, and charts always agree; fallbacks match those tokens.
const STATUS_COLORS = {
    Reported: cssToken('--status-reported', '#C81E1E'),
    Received: cssToken('--status-received', '#FFB366'),
    Dispatched: cssToken('--status-dispatched', '#0F766E'),
    Completed: cssToken('--dispatcher-status-completed', '#1D4ED8'),
};

function cssToken(name, fallback) {
    const scope = document.querySelector('.dispatcher-ui .dashboard-main') || document.documentElement;
    const value = getComputedStyle(scope).getPropertyValue(name).trim();

    return value || fallback;
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-resqlink-map]').forEach(initializeMap);
});

async function initializeMap(wrapper) {
    const message = wrapper.querySelector('[data-map-message]');
    const mapContainer = wrapper.querySelector('.resqlink-map');
    const map = createLocalMap(mapContainer);
    // Store map instance on the container for later access
    mapContainer.mapInstance = map;
    addLocalMapControls(map, 'bottom-right');
    map.on('error', () => showMessage(message, 'The local map background is unavailable. Check the local tile server.', true));

    const isFocusedIncidentMap = Boolean(wrapper.dataset.focusIncidentId);
    const datasetsPromise = isFocusedIncidentMap
        ? Promise.resolve({})
        : loadLocalMapDatasets((name) => {
            showMessage(message, `${formatName(name)} map data is unavailable.`, true);
        });

    map.on('load', async () => {
        const datasets = await datasetsPromise;
        if (!isFocusedIncidentMap) {
            addReferenceLayers(map, datasets);
            bindSearch(map, wrapper, datasets);
        }

        const incidents = await loadIncidents(wrapper, message);
        const visibleIncidents = selectIncidentFeatures(incidents, wrapper.dataset.focusIncidentId);
        addIncidentLayers(map, visibleIncidents);
        bindIncidentOverview(map, wrapper);
        bindMapFilters(map, wrapper, visibleIncidents);
        setInitialView(map, wrapper, visibleIncidents, datasets.barangays);
        if (!isFocusedIncidentMap) bindMapInspection(map);
    });
}

function addReferenceLayers(map, datasets) {
    addGeoJsonLayer(map, 'dispatcher-roads', datasets.roads, 'line', {
        'line-color': '#A89588', 'line-opacity': 0.55, 'line-width': 1.2,
    });
    addGeoJsonLayer(map, 'dispatcher-barangay-fill', datasets.barangays, 'fill', {
        'fill-color': '#F3500A',
        'fill-opacity': ['case', ['boolean', ['feature-state', 'hover'], false], 0.12, 0],
    }, true);
    addGeoJsonLayer(map, 'dispatcher-barangay-outline', datasets.barangays, 'line', {
        'line-color': '#920004',
        'line-opacity': ['case', ['boolean', ['feature-state', 'hover'], false], 1, 0.25],
        'line-width': ['case', ['boolean', ['feature-state', 'hover'], false], 2.5, 1],
    }, true);
    addGeoJsonLayer(map, 'dispatcher-landmarks', datasets.landmarks, 'circle', {
        'circle-radius': 2.5, 'circle-color': '#F6C453', 'circle-opacity': 0.88,
        'circle-stroke-color': '#765000', 'circle-stroke-width': 0.9,
    });
    addGeoJsonLayer(map, 'dispatcher-facilities', datasets.facilities, 'circle', {
        'circle-radius': 6, 'circle-color': cssToken('--dispatcher-primary', '#F37100'), 'circle-opacity': 0.96,
        'circle-stroke-color': '#fff', 'circle-stroke-width': 2,
    });
    bindBarangayHover(map);
}

function addGeoJsonLayer(map, id, data, type, paint, generateId = false) {
    if (!data) return;
    const sourceId = id.includes('barangay') ? 'dispatcher-barangays' : id;
    if (!map.getSource(sourceId)) map.addSource(sourceId, { type: 'geojson', data, generateId });
    map.addLayer({ id, source: sourceId, type, paint });
}

function bindBarangayHover(map) {
    let hoveredId = null;
    const layers = ['dispatcher-barangay-fill', 'dispatcher-barangay-outline'];
    const clear = () => {
        if (hoveredId !== null) map.setFeatureState({ source: 'dispatcher-barangays', id: hoveredId }, { hover: false });
        hoveredId = null;
        map.getCanvas().style.cursor = '';
    };
    layers.forEach((layer) => {
        map.on('mousemove', layer, (event) => {
            clear();
            hoveredId = event.features[0]?.id ?? null;
            if (hoveredId !== null) map.setFeatureState({ source: 'dispatcher-barangays', id: hoveredId }, { hover: true });
            map.getCanvas().style.cursor = 'pointer';
        });
        map.on('mouseleave', layer, clear);
    });
}

async function loadIncidents(wrapper, message) {
    try {
        const incidents = await loadGeoJson(wrapper.dataset.incidentsUrl);
        if (!incidents.features?.length) showMessage(message, 'No reported incidents have map coordinates yet.', false);
        return incidents;
    } catch (error) {
        showMessage(message, 'Incident locations could not be loaded.', true);
        console.error('Unable to load dispatcher incidents.', error);
        return { type: 'FeatureCollection', features: [] };
    }
}

function selectIncidentFeatures(collection, focusIncidentId) {
    if (!focusIncidentId) return collection;
    return {
        ...collection,
        features: collection.features.filter((feature) => String(feature.properties?.id) === String(focusIncidentId)),
    };
}

function addIncidentLayers(map, incidents) {
    const radiusFeatures = incidents.features
        .filter((feature) => Number(feature.properties?.impact_radius) > 0)
        .map((feature) => ({
            ...radiusPolygon({ lng: feature.geometry.coordinates[0], lat: feature.geometry.coordinates[1] }, Number(feature.properties.impact_radius)),
            properties: {
                status: feature.properties.status,
                category: feature.properties.category,
            },
        }));

    map.addSource('dispatcher-impact-radii', {
        type: 'geojson', data: { type: 'FeatureCollection', features: radiusFeatures },
    });
    map.addLayer({
        id: 'dispatcher-impact-radii', source: 'dispatcher-impact-radii', type: 'fill',
        paint: { 'fill-color': statusColorExpression(), 'fill-opacity': 0.16 },
    });
    map.addSource('dispatcher-incidents', { type: 'geojson', data: incidents });
    map.addLayer({
        id: 'dispatcher-incidents', source: 'dispatcher-incidents', type: 'circle',
        paint: {
            'circle-radius': 9, 'circle-color': statusColorExpression(),
            'circle-stroke-color': '#ffffff', 'circle-stroke-width': 2.5,
        },
    });

    // Store incidents data for status updates
    map.dispatcherIncidentsData = incidents;
}

function statusColorExpression() {
    return ['match', ['get', 'status'],
        'Reported', STATUS_COLORS.Reported,
        'Received', STATUS_COLORS.Received,
        'Dispatched', STATUS_COLORS.Dispatched,
        'Completed', STATUS_COLORS.Completed,
        '#5A0006'];
}

function bindIncidentOverview(map, wrapper) {
    const dialog = wrapper.querySelector('[data-map-incident-overview]');
    if (!dialog) return;

    const closeButton = dialog.querySelector('[data-overview-close]');
    const detailLink = dialog.querySelector('[data-overview-detail]');
    closeButton?.addEventListener('click', () => dialog.close());

    map.on('mouseenter', 'dispatcher-incidents', () => { map.getCanvas().style.cursor = 'pointer'; });
    map.on('mouseleave', 'dispatcher-incidents', () => { map.getCanvas().style.cursor = ''; });
    map.on('click', 'dispatcher-incidents', (event) => {
        event.originalEvent.cancelBubble = true;
        const feature = event.features?.[0];
        if (!feature) return;

        const incident = feature.properties || {};
        const coordinates = feature.geometry?.coordinates || [];
        const fields = {
            reference: incident.reference || 'Incident',
            status: incident.status,
            category: incident.category,
            reporter: incident.reporter,
            reportedAt: formatReportedAt(incident.reported_at),
            severity: incident.severity,
            affectedPopulation: incident.affected_population,
            barangay: incident.barangay,
            nearestLandmark: incident.nearest_landmark,
            coordinates: coordinates.length >= 2
                ? `${Number(coordinates[1]).toFixed(5)}, ${Number(coordinates[0]).toFixed(5)}`
                : null,
            impactRadius: Number(incident.impact_radius) > 0
                ? `${Number(incident.impact_radius).toLocaleString()} m`
                : null,
            notes: incident.notes || 'No notes provided',
        };

        Object.entries(fields).forEach(([name, value]) => {
            const field = dialog.querySelector(`[data-overview-field="${name}"]`);
            if (field) field.textContent = value === null || value === undefined || value === '' ? 'Not provided' : String(value);
        });

        if (detailLink) detailLink.href = incident.detail_url || '#';
        if (!dialog.open) dialog.showModal();
    });
}

function formatReportedAt(value) {
    if (!value) return null;

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return null;

    return new Intl.DateTimeFormat('en-PH', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Manila',
    }).format(date);
}

function bindMapFilters(map, wrapper, incidents) {
    const categoryFilter = wrapper.querySelector('#map-category-filter [data-dropdown-value]');

    let selectedStatus = wrapper.querySelector('[data-map-filter].active')?.dataset.mapFilter || 'all';
    let selectedCategory = categoryFilter?.value || 'all';
    const applyFilters = () => {
        const filters = [];
        if (selectedStatus !== 'all') filters.push(['==', ['get', 'status'], selectedStatus]);
        if (selectedCategory !== 'all') filters.push(['==', ['get', 'category'], selectedCategory]);
        const filter = filters.length > 1 ? ['all', ...filters] : (filters[0] || null);

        ['dispatcher-incidents', 'dispatcher-impact-radii'].forEach((layer) => {
            if (map.getLayer(layer)) map.setFilter(layer, filter);
        });
        if (map.getLayer('dispatcher-facilities')) {
            map.setLayoutProperty(
                'dispatcher-facilities',
                'visibility',
                selectedStatus === 'all' ? 'visible' : 'none',
            );
        }
    };

    wrapper.querySelectorAll('[data-map-filter]').forEach((button) => {
        button.addEventListener('click', () => {
            selectedStatus = button.dataset.mapFilter;
            wrapper.querySelectorAll('[data-map-filter]').forEach((item) => {
                const isActive = item === button;
                item.classList.toggle('active', isActive);
                item.setAttribute('aria-pressed', String(isActive));
            });
            applyFilters();
        });
    });

    categoryFilter?.addEventListener('change', () => {
        selectedCategory = categoryFilter.value || 'all';
        applyFilters();
    });
}

function bindSearch(map, wrapper, datasets) {
    const input = wrapper.querySelector('.map-search-box input');
    input?.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        const query = input.value.trim().toLowerCase();
        const features = [...(datasets.barangays?.features || []), ...(datasets.landmarks?.features || [])];
        const match = features.find((feature) => featureName(feature).toLowerCase() === query)
            || features.find((feature) => featureName(feature).toLowerCase().includes(query));
        const bounds = featureBounds(match);
        if (bounds) map.fitBounds(bounds, { padding: 45, maxZoom: 16 });
        else showMessage(wrapper.querySelector('[data-map-message]'), 'No matching barangay or landmark was found.', true);
    });
}

function setInitialView(map, wrapper, incidents, barangays) {
    const focusLat = Number(wrapper.dataset.focusLat);
    const focusLng = Number(wrapper.dataset.focusLng);
    if (Number.isFinite(focusLat) && Number.isFinite(focusLng)) {
        map.flyTo({ center: [focusLng, focusLat], zoom: 15 });
        return;
    }
    const coordinates = incidents.features.map((feature) => feature.geometry.coordinates);
    if (coordinates.length) {
        const bounds = coordinates.reduce((result, coordinate) => result.extend(coordinate), new maplibregl.LngLatBounds(coordinates[0], coordinates[0]));
        map.fitBounds(bounds, { padding: 60, maxZoom: 15 });
        return;
    }
    const bounds = featureBounds({
        geometry: { coordinates: barangays?.features?.map((feature) => feature.geometry.coordinates) || [] },
    });
    if (bounds) map.fitBounds(bounds, { padding: 35, maxZoom: 13 });
}

function bindMapInspection(map) {
    map.on('click', (event) => {
        if (map.queryRenderedFeatures(event.point, { layers: ['dispatcher-incidents'] }).length) return;
        const barangay = map.queryRenderedFeatures(event.point, { layers: ['dispatcher-barangay-fill'] })[0];
        const name = barangay ? featureName(barangay) : 'Outside mapped Cebu City barangays';
        new maplibregl.Popup()
            .setLngLat(event.lngLat)
            .setHTML(`<strong>${escapeHtml(name)}</strong><br>${event.lngLat.lat.toFixed(5)}, ${event.lngLat.lng.toFixed(5)}`)
            .addTo(map);
    });
}

function showMessage(element, text, isError) {
    if (!element) return;
    element.hidden = false;
    element.textContent = text;
    element.classList.toggle('error', isError);
}

function formatName(value) {
    return value.charAt(0).toUpperCase() + value.slice(1);
}

// Update incident marker status on the map
function updateIncidentMapStatus(incidentId, newStatus) {
    document.querySelectorAll('[data-resqlink-map]').forEach((wrapper) => {
        const mapElement = wrapper.querySelector('.resqlink-map');
        if (!mapElement || !mapElement.mapInstance) return;

        const map = mapElement.mapInstance;
        if (!map.dispatcherIncidentsData) return;

        // Update the incident status in the stored data
        const incident = map.dispatcherIncidentsData.features.find(
            (feature) => String(feature.properties?.id) === String(incidentId)
        );

        if (incident) {
            incident.properties.status = newStatus;
            // Update the map source with the new data
            const source = map.getSource('dispatcher-incidents');
            if (source) {
                source.setData(map.dispatcherIncidentsData);
            }
        }
    });
}

// Expose function globally for status confirmation script
window.updateIncidentMapStatus = updateIncidentMapStatus;
