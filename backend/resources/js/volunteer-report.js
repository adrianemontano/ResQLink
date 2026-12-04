import {
    addLocalMapControls,
    createLocalMap,
    featureBounds,
    loadLocalMapDatasets,
    maplibregl,
} from './map/local-map';
import { barangayName, bindFormControls } from './volunteer-map-pin';
import { barangayValueField, populateBarangayDropdown, setBarangayDropdownValue } from './volunteer-barangay-dropdown';
import { bindIncidentAttachmentValidation } from './volunteer-incident-attachments';
import './volunteer-incident-photo';
import './volunteer-media-picker';
import './volunteer-media-viewer';
import { bindIncidentFormConfirmations } from './volunteer-confirm';

document.addEventListener('DOMContentLoaded', () => {
    bindIncidentAttachmentValidation();
    document.querySelectorAll('[data-volunteer-map]').forEach(initializeMap);
});
document.addEventListener('DOMContentLoaded', bindIncidentFormConfirmations);

async function initializeMap(wrapper) {
    const map = createLocalMap(wrapper.querySelector('[data-map-canvas]'));
    addLocalMapControls(map);

    const datasetsPromise = loadDatasets(wrapper);
    // Fill the barangay dropdown as soon as the data arrives, without waiting
    // for the map: a slow or unavailable tile server must not leave it empty.
    datasetsPromise.then((datasets) => fillBarangayOptions(datasets.barangays));
    map.on('load', async () => {
        const datasets = await datasetsPromise;
        addOverlayLayers(map, datasets);
        bindBarangaySearch(map, wrapper, datasets.barangays);
    });
    bindFormControls(map, wrapper);
}

async function loadDatasets(wrapper) {
    return loadLocalMapDatasets((name, error) => {
        showMapError(wrapper, `${name} overlay unavailable.`);
        console.error(`Unable to load volunteer ${name} overlay.`, error);
    });
}

function addOverlayLayers(map, datasets) {
    const hoverPopup = new maplibregl.Popup({ closeButton: false, closeOnClick: false, className: 'volunteer-hover-popup' });
    if (datasets.roads) addGeoJsonLayer(map, 'volunteer-roads', datasets.roads, { type: 'line', paint: { 'line-color': '#64748b', 'line-opacity': 0.55, 'line-width': 1.2 } });
    if (datasets.barangays) addBarangayLayers(map, datasets.barangays, hoverPopup);
    if (datasets.landmarks) addGeoJsonLayer(map, 'volunteer-landmarks', datasets.landmarks, { type: 'circle', paint: { 'circle-radius': 3, 'circle-color': '#f59e0b', 'circle-opacity': 0.55, 'circle-stroke-color': '#64748b', 'circle-stroke-opacity': 0.55, 'circle-stroke-width': 1 } }, true, hoverPopup);
    addSelectedLandmarkLayer(map);
    if (datasets.facilities) addGeoJsonLayer(map, 'volunteer-facilities', datasets.facilities, { type: 'circle', paint: { 'circle-radius': 7, 'circle-color': '#2563eb', 'circle-opacity': 0.7, 'circle-stroke-color': '#fff', 'circle-stroke-opacity': 0.7, 'circle-stroke-width': 2 } }, true, hoverPopup);
}

function addSelectedLandmarkLayer(map) {
    map.addSource('volunteer-selected-landmark', { type: 'geojson', data: { type: 'FeatureCollection', features: [] } });
    map.addLayer({ id: 'volunteer-selected-landmark', source: 'volunteer-selected-landmark', type: 'circle', paint: { 'circle-radius': 8, 'circle-color': '#dc2626', 'circle-opacity': 0.95, 'circle-stroke-color': '#fff', 'circle-stroke-width': 2 } });
}

function addBarangayLayers(map, data, hoverPopup) {
    map.__resqlinkBarangayFeatures = data.features || [];
    map.addSource('volunteer-barangays', { type: 'geojson', data, generateId: true });
    map.addLayer({ id: 'volunteer-barangay-fill', source: 'volunteer-barangays', type: 'fill', paint: { 'fill-color': '#2563eb', 'fill-opacity': ['case', ['boolean', ['feature-state', 'hover'], false], 0.12, 0] } });
    map.addLayer({ id: 'volunteer-barangay-outline', source: 'volunteer-barangays', type: 'line', paint: { 'line-color': '#1d4ed8', 'line-opacity': ['case', ['boolean', ['feature-state', 'hover'], false], 1, 0], 'line-width': ['case', ['boolean', ['feature-state', 'hover'], false], 2.5, 0] } });
    bindBarangayHover(map, hoverPopup);
}

function bindBarangaySearch(map, wrapper, data) {
    if (!data?.features?.length) return;
    const mapSearch = wrapper.querySelector('[data-barangay-search]');
    const formField = barangayValueField();
    const trigger = formField?.closest('[data-dispatcher-dropdown]')?.querySelector('[data-dropdown-trigger]');
    const features = data.features
        .map((feature) => ({ feature, name: barangayName(feature) }))
        .filter(({ name }) => name);
    const select = (value) => {
        const match = features.find(({ name }) => name.toLowerCase() === value.trim().toLowerCase());
        if (!match) return;
        const bounds = featureBounds(match.feature);
        if (bounds) map.fitBounds(bounds, { padding: 35, maxZoom: 15, animate: true });
        highlightBarangay(map, match.feature);
        if (formField) setBarangayDropdownValue(formField, match.name);
        if (mapSearch) mapSearch.value = match.name;
    };
    mapSearch?.addEventListener('change', () => select(mapSearch.value));
    mapSearch?.addEventListener('keydown', (event) => { if (event.key === 'Enter') select(mapSearch.value); });
    formField?.addEventListener('change', () => select(formField.value));
    trigger?.addEventListener('change', () => select(trigger.value));
}

function fillBarangayOptions(data) {
    if (!data?.features?.length) return;
    populateBarangayDropdown(data.features.map(barangayName));
}

function highlightBarangay(map, feature) {
    const source = map.getSource('volunteer-selected-barangay');
    const data = { type: 'FeatureCollection', features: [feature] };
    if (source) source.setData(data);
    else {
        map.addSource('volunteer-selected-barangay', { type: 'geojson', data });
        map.addLayer({ id: 'volunteer-selected-barangay', source: 'volunteer-selected-barangay', type: 'line', paint: { 'line-color': '#dc2626', 'line-width': 3, 'line-opacity': 0.9 } });
    }
    window.clearTimeout(map.__barangayHighlightTimer);
    map.__barangayHighlightTimer = window.setTimeout(() => map.getSource('volunteer-selected-barangay')?.setData({ type: 'FeatureCollection', features: [] }), 1800);
}

function bindBarangayHover(map, hoverPopup) {
    let hoveredId = null;
    const enterBarangay = (event) => {
        map.getCanvas().style.cursor = 'pointer';
        hoveredId = event.features[0]?.id;
        if (hoveredId !== undefined) map.setFeatureState({ source: 'volunteer-barangays', id: hoveredId }, { hover: true });
        showFeaturePopup(map, event, event.features[0], 'Barangay', hoverPopup);
    };
    const moveBarangay = (event) => {
        if (event.features[0]) showFeaturePopup(map, event, event.features[0], 'Barangay', hoverPopup);
    };
    const leaveBarangay = () => {
        map.getCanvas().style.cursor = '';
        if (hoveredId !== null) map.setFeatureState({ source: 'volunteer-barangays', id: hoveredId }, { hover: false });
        hoveredId = null;
        hoverPopup.remove();
    };
    ['volunteer-barangay-fill', 'volunteer-barangay-outline'].forEach((layer) => {
        map.on('mouseenter', layer, enterBarangay);
        map.on('mousemove', layer, moveBarangay);
        map.on('mouseleave', layer, leaveBarangay);
    });
}

function addGeoJsonLayer(map, name, data, layer, interactive = false, hoverPopup = null) {
    if (name === 'volunteer-landmarks') map.__resqlinkLandmarkFeatures = data.features || [];
    map.addSource(name, { type: 'geojson', data, generateId: true });
    map.addLayer({ id: name, source: name, ...layer });
    if (interactive) {
        map.on('mouseenter', name, (event) => {
            map.getCanvas().style.cursor = 'pointer';
            showFeaturePopup(map, event, event.features[0], name === 'volunteer-facilities' ? 'Emergency facility' : 'Landmark', hoverPopup);
        });
        map.on('mouseleave', name, () => { map.getCanvas().style.cursor = ''; hoverPopup?.remove(); });
    }
}

function showFeaturePopup(map, event, feature, type, popup) {
    const properties = feature?.properties || {};
    const name = properties.ADM4_EN || properties.psgc_name || properties.name || properties.NAME || properties.fname || properties.amenity || type;
    popup
        .setLngLat(event.lngLat)
        .setHTML(`<strong>${escapeHtml(type)}</strong><br>${escapeHtml(name)}`)
        .addTo(map);
}

function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[character]));
}

function showMapError(wrapper, message) {
    const error = document.createElement('small');
    error.className = 'volunteer-map-error';
    error.textContent = message;
    wrapper.append(error);
}
