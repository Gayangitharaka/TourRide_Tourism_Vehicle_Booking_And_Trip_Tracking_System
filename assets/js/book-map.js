(function () {
  const root = document.getElementById('book-map');
  const pickupInput = document.getElementById('pickup');
  const destinationInput = document.getElementById('destination');
  if (!root || !pickupInput || !destinationInput) {
    return;
  }

  let map = null;
  let target = 'pickup';
  let pickupMarker = null;
  let destinationMarker = null;
  let lines = [];
  let routeToken = 0;
  const applied = { pickup: '', destination: '' };

  function readable(value, position) {
    const fallback = position.lat().toFixed(5) + ', ' + position.lng().toFixed(5);
    const name = String(value || '').replace(/,\s*Sri Lanka$/i, '').trim();
    if (!name) {
      return fallback;
    }
    return name.length > 240 ? name.slice(0, 240) : name;
  }

  function markerFor(which) {
    return which === 'pickup' ? pickupMarker : destinationMarker;
  }

  function putMarker(which, position) {
    const current = markerFor(which);
    if (current) {
      current.setPosition(position);
      return;
    }
    const created = new google.maps.Marker({
      map: map,
      position: position,
      label: which === 'pickup' ? 'A' : 'B',
      title: which === 'pickup' ? 'Pickup' : 'Destination',
    });
    if (which === 'pickup') {
      pickupMarker = created;
    } else {
      destinationMarker = created;
    }
  }

  function clearLines() {
    lines.forEach(function (line) {
      line.setMap(null);
    });
    lines = [];
  }

  function latRad(lat) {
    const sin = Math.sin((lat * Math.PI) / 180);
    const rad = Math.log((1 + sin) / (1 - sin)) / 2;
    return Math.max(Math.min(rad, Math.PI), -Math.PI) / 2;
  }

  function fitTo(bounds) {
    if (!map || !bounds || bounds.isEmpty()) {
      return;
    }
    const ne = bounds.getNorthEast();
    const sw = bounds.getSouthWest();
    const pad = 56;
    const width = Math.max(root.clientWidth - pad * 2, 1);
    const height = Math.max(root.clientHeight - pad * 2, 1);
    const latFraction = Math.abs(latRad(ne.lat()) - latRad(sw.lat())) / Math.PI;
    let lngDiff = ne.lng() - sw.lng();
    if (lngDiff < 0) {
      lngDiff += 360;
    }
    const lngFraction = lngDiff / 360;
    if (!latFraction || !lngFraction) {
      map.setCenter(bounds.getCenter());
      map.setZoom(14);
      return;
    }
    const zoom = Math.min(
      Math.log2(height / 256 / latFraction),
      Math.log2(width / 256 / lngFraction),
      16
    );
    map.setCenter(bounds.getCenter());
    map.setZoom(zoom);
  }

  function frameMarkers() {
    if (!map) {
      return;
    }
    if (pickupMarker && destinationMarker) {
      const bounds = new google.maps.LatLngBounds();
      bounds.extend(pickupMarker.getPosition());
      bounds.extend(destinationMarker.getPosition());
      fitTo(bounds);
      return;
    }
    const only = pickupMarker || destinationMarker;
    if (only) {
      map.panTo(only.getPosition());
      if (map.getZoom() < 12) {
        map.setZoom(12);
      }
    }
  }

  async function drawRoute() {
    if (!pickupMarker || !destinationMarker || !google.maps.importLibrary) {
      frameMarkers();
      publishDistance(null);
      return;
    }
    const token = ++routeToken;
    const origin = pickupMarker.getPosition();
    const destination = destinationMarker.getPosition();
    try {
      const { Route } = await google.maps.importLibrary('routes');
      const { routes } = await Route.computeRoutes({
        origin: origin,
        destination: destination,
        travelMode: 'DRIVING',
        fields: ['path', 'distanceMeters'],
      });
      if (token !== routeToken) {
        return;
      }
      const route = routes && routes[0];
      if (!route || !route.path || !route.path.length) {
        frameMarkers();
        publishDistance(null);
        return;
      }
      clearLines();
      lines = route.createPolylines();
      const bounds = new google.maps.LatLngBounds();
      lines.forEach(function (line) {
        line.setMap(map);
      });
      route.path.forEach(function (point) {
        bounds.extend(point);
      });
      bounds.extend(origin);
      bounds.extend(destination);
      fitTo(bounds);
      publishDistance(route.distanceMeters);
    } catch (error) {
      if (token !== routeToken) {
        return;
      }
      clearLines();
      frameMarkers();
      publishDistance(null);
    }
  }

  function publishDistance(meters) {
    if (typeof window.tourrideSetDistance === 'function') {
      var value = typeof meters === 'number' ? meters : Number(meters);
      window.tourrideSetDistance(value > 0 ? value : null);
    }
  }

  async function locate(address) {
    if (!address) {
      return null;
    }
    try {
      const { Place } = await google.maps.importLibrary('places');
      const { places } = await Place.searchByText({
        textQuery: address + ', Sri Lanka',
        fields: ['location'],
        maxResultCount: 1,
      });
      return places && places[0] ? places[0].location : null;
    } catch (error) {
      return null;
    }
  }

  async function nameAt(position, input, which) {
    let address = '';
    try {
      const { Place } = await google.maps.importLibrary('places');
      const { places } = await Place.searchNearby({
        fields: ['formattedAddress'],
        locationRestriction: {
          center: { lat: position.lat(), lng: position.lng() },
          radius: 800,
        },
        maxResultCount: 1,
      });
      address = places && places[0] ? places[0].formattedAddress : '';
    } catch (error) {
      address = '';
    }
    input.value = readable(address, position);
    applied[which] = input.value.trim();
    putMarker(which, position);
    if (which === 'pickup') {
      target = 'destination';
      root.dataset.target = 'destination';
      destinationInput.focus();
    }
    drawRoute();
  }

  function watchField(input, which) {
    let timer = 0;
    async function apply() {
      const address = input.value.trim();
      if (address === applied[which]) {
        return;
      }
      if (address.length < 3) {
        const current = markerFor(which);
        if (current) {
          current.setMap(null);
        }
        if (which === 'pickup') {
          pickupMarker = null;
        } else {
          destinationMarker = null;
        }
        applied[which] = address;
        clearLines();
        frameMarkers();
        publishDistance(null);
        return;
      }
      const position = await locate(address);
      if (!position || input.value.trim() !== address) {
        return;
      }
      applied[which] = address;
      putMarker(which, position);
      drawRoute();
    }
    input.addEventListener('input', function () {
      window.clearTimeout(timer);
      timer = window.setTimeout(apply, 500);
    });
    input.addEventListener('change', function () {
      window.clearTimeout(timer);
      apply();
    });
  }

  window.bookMapReady = async function () {
    if (!window.google || !google.maps) {
      return;
    }
    map = new google.maps.Map(root, {
      center: { lat: 7.2906, lng: 80.6337 },
      zoom: 7,
      mapId: 'DEMO_MAP_ID',
      renderingType: 'VECTOR',
      mapTypeControl: false,
      streetViewControl: false,
      fullscreenControl: false,
    });
    let ignoreFocus = false;
    function choose(which) {
      target = which;
      root.dataset.target = which;
    }
    if (document.activeElement === destinationInput) {
      choose('destination');
    }
    pickupInput.addEventListener('pointerdown', function () { choose('pickup'); });
    destinationInput.addEventListener('pointerdown', function () { choose('destination'); });
    root.addEventListener('pointerdown', function () { ignoreFocus = true; }, true);
    window.addEventListener('pointerup', function () {
      setTimeout(function () { ignoreFocus = false; }, 0);
    });
    document.addEventListener('focusin', function (event) {
      if (ignoreFocus || root.contains(event.target)) {
        return;
      }
      if (event.target === pickupInput) {
        choose('pickup');
      } else if (event.target === destinationInput) {
        choose('destination');
      }
    });
    map.addListener('click', function (event) {
      const which = root.dataset.target === 'destination' ? 'destination' : 'pickup';
      const input = which === 'pickup' ? pickupInput : destinationInput;
      nameAt(event.latLng, input, which);
    });
    watchField(pickupInput, 'pickup');
    watchField(destinationInput, 'destination');

    const pickupPosition = await locate(pickupInput.value.trim());
    const destinationPosition = await locate(destinationInput.value.trim());
    if (pickupPosition) {
      putMarker('pickup', pickupPosition);
    }
    if (destinationPosition) {
      putMarker('destination', destinationPosition);
    }
    if (pickupPosition && destinationPosition) {
      drawRoute();
    }
  };
})();
