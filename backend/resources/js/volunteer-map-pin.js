/**
 * Volunteer incident pin and impact radius, kept in sync both ways:
 * - Map → fields: clicking or dragging the pin fills latitude/longitude and the
 *   barangay/landmark; the slider fills the impact radius field.
 * - Fields → map: typing latitude/longitude moves the pin and recenters the
 *   map; typing an impact radius redraws the circle and moves the slider.
 * On load, saved coordinates (Edit Incident, or a form returned with errors)
 * are shown as a pin without overwriting the barangay or landmark.
 */
import { maplibregl, radiusPolygon } from './map/local-map';
import { barangayValueField, setBarangayDropdownValue } from './volunteer-barangay-dropdown';

const TYPING_DELAY_MS = 500;

export function bindFormControls(map, wrapper) {
    const latitude = document.querySelector('[name="latitude"]');
    const longitude = document.querySelector('[name="longitude"]');
    const radius = document.querySelector('[name="impact_radius"]');
    const slider = wrapper.querySelector('[data-radius-slider]');
    const radiusValue = wrapper.querySelector('[data-radius-value]');
    const noPin = wrapper.querySelector('[data-no-pin]');
    const barangayField = barangayValueField();
    const landmarkField = document.querySelector('[data-landmark-field]');
    let marker;
    let circleSource;
    let radiusVisible = false;
    let mapReady = false;
    let pendingPin = null;

    // The typed radius wins; the slider value is the fallback while the field is empty or invalid.
    const currentRadius = () => validRadius(radius.value) ?? Number(slider.value);
    const drawRadius = () => {
        radiusValue.textContent = String(currentRadius());
        if (circleSource && radiusVisible) circleSource.setData(radiusPolygon(marker.getLngLat(), currentRadius()));
    };
    const onSliderMoved = () => {
        radius.value = slider.value;
        drawRadius();
    };
    const onRadiusTyped = () => {
        const value = validRadius(radius.value);
        // The slider only spans its min–max range; a value outside it stays in the field and on the map.
        if (value !== null) slider.value = String(clamp(value, Number(slider.min), Number(slider.max)));
        drawRadius();
    };

    const showPin = (position) => {
        if (!mapReady) {
            pendingPin = position;
            return;
        }
        noPin.hidden = true;
        if (!marker) {
            marker = new maplibregl.Marker({ color: '#2563eb', draggable: true }).setLngLat(position).addTo(map);
            map.addSource('volunteer-impact-radius', { type: 'geojson', data: radiusPolygon(position, currentRadius()) });
            map.addLayer({ id: 'volunteer-impact-radius', source: 'volunteer-impact-radius', type: 'fill', paint: { 'fill-color': '#2563eb', 'fill-opacity': 0.16 } });
            circleSource = map.getSource('volunteer-impact-radius');
            marker.on('dragstart', () => { radiusVisible = false; circleSource.setData({ type: 'FeatureCollection', features: [] }); });
            marker.on('drag', () => { writeCoordinates(marker.getLngLat()); syncPlace(marker.getLngLat()); });
            marker.on('dragend', () => { radiusVisible = true; drawRadius(); });
        } else marker.setLngLat(position);
        radiusVisible = true;
        drawRadius();
    };
    const writeCoordinates = (position) => {
        latitude.value = Number(position.lat).toFixed(7);
        longitude.value = Number(position.lng).toFixed(7);
    };
    const syncPlace = (position) => {
        // Skip until the barangay overlay has loaded, so an early lookup cannot clear the landmark.
        if (!map.__resqlinkBarangayFeatures) return;
        const barangay = findBarangayAtPosition(map, position);
        if (barangay && barangayField) setBarangayDropdownValue(barangayField, barangayName(barangay));
        updateLandmarkChoices(map, position, barangay, landmarkField);
    };
    const onMapClicked = (event) => {
        showPin(event.lngLat);
        writeCoordinates(event.lngLat);
        syncPlace(event.lngLat);
    };
    const onCoordinatesTyped = () => {
        const position = typedPosition(latitude, longitude);
        if (!position) return;
        showPin(position);
        map.easeTo({ center: [position.lng, position.lat], zoom: Math.max(map.getZoom(), 15) });
        syncPlace(position);
    };

    map.once('load', () => {
        mapReady = true;
        if (pendingPin) showPin(pendingPin);
    });
    map.on('click', onMapClicked);
    slider.addEventListener('input', onSliderMoved);
    radius.addEventListener('input', onRadiusTyped);
    let typingTimer;
    [latitude, longitude].forEach((field) => field.addEventListener('input', () => {
        window.clearTimeout(typingTimer);
        typingTimer = window.setTimeout(onCoordinatesTyped, TYPING_DELAY_MS);
    }));

    onRadiusTyped();
    const savedPosition = typedPosition(latitude, longitude);
    if (savedPosition) {
        map.jumpTo({ center: [savedPosition.lng, savedPosition.lat], zoom: 15 });
        showPin(savedPosition);
    }
}

function validRadius(value) {
    const number = Number(value);
    return value !== '' && Number.isFinite(number) && number > 0 ? number : null;
}

function typedPosition(latitude, longitude) {
    if (latitude.value.trim() === '' || longitude.value.trim() === '') return null;
    const lat = Number(latitude.value);
    const lng = Number(longitude.value);
    if (!Number.isFinite(lat) || !Number.isFinite(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180) return null;
    return { lat, lng };
}

function clamp(value, min, max) {
    return Math.min(Math.max(value, min), max);
}

export function barangayName(feature) {
    const properties = feature.properties || {};
    return properties.ADM4_EN || properties.psgc_name || properties.name || properties.NAME || '';
}

function updateLandmarkChoices(map, position, barangay, landmarkField) {
    if (!landmarkField) return;
    const datalist = document.querySelector('#landmark-options');
    if (!datalist) return;
    if (!barangay) {
        datalist.replaceChildren();
        landmarkField.value = '';
        map.getSource('volunteer-selected-landmark')?.setData({ type: 'FeatureCollection', features: [] });
        return;
    }
    const landmarks = (map.__resqlinkLandmarkFeatures || [])
        .filter((feature) => pointInGeometry(feature.geometry?.coordinates, barangay.geometry))
        .map((feature) => ({ feature, name: landmarkName(feature) }))
        .filter(({ name }) => name);
    datalist.replaceChildren(...landmarks.map(({ name }) => {
        const option = document.createElement('option');
        option.value = name;
        return option;
    }));
    const nearest = landmarks
        .map((landmark) => ({ ...landmark, distance: distanceBetween(position, landmark.feature.geometry.coordinates) }))
        .sort((first, second) => first.distance - second.distance)[0];
    landmarkField.value = nearest?.name || '';
    map.getSource('volunteer-selected-landmark')?.setData({
        type: 'FeatureCollection',
        features: nearest ? [nearest.feature] : [],
    });
}

function landmarkName(feature) {
    const properties = feature.properties || {};
    return properties.name || properties.NAME || properties.amenity || properties.shop || '';
}

function distanceBetween(first, second) {
    return Math.hypot(first.lng - second[0], first.lat - second[1]);
}

function findBarangayAtPosition(map, position) {
    const features = map.__resqlinkBarangayFeatures || [];
    return features.find((feature) => pointInGeometry([position.lng, position.lat], feature.geometry));
}

function pointInGeometry(point, geometry) {
    if (!geometry) return false;
    if (geometry.type === 'Polygon') return pointInPolygon(point, geometry.coordinates[0]);
    return geometry.coordinates?.some((polygon) => pointInPolygon(point, polygon[0])) || false;
}

function pointInPolygon([x, y], polygon) {
    let inside = false;
    for (let index = 0, previous = polygon.length - 1; index < polygon.length; previous = index++) {
        const [xi, yi] = polygon[index];
        const [xj, yj] = polygon[previous];
        const intersects = ((yi > y) !== (yj > y)) && x < ((xj - xi) * (y - yi)) / (yj - yi) + xi;
        if (intersects) inside = !inside;
    }
    return inside;
}
