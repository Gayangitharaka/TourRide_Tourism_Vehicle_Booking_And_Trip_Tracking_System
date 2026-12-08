(function () {
  const root = document.getElementById('live-map');
  if (!root) {
    return;
  }

  const time = document.getElementById('location-time');
  const note = document.getElementById('location-note');
  const alertBox = document.getElementById('location-alert');
  let mapApi = null;
  let pollTimer = 0;
  let shareTimer = 0;
  let sharing = false;
  let busy = false;

  function showAlert(message, kind) {
    if (!alertBox) {
      return;
    }
    alertBox.hidden = message === '';
    alertBox.className = 'alert alert-' + (kind || 'error');
    alertBox.textContent = message;
  }

  function place(lat, lng, recordedAt) {
    if (time && recordedAt) {
      time.textContent = recordedAt;
    }
    if (note && root.dataset.mode !== 'driver' && root.dataset.status === 'IN_PROGRESS') {
      note.textContent = 'The marker follows the latest point from the driver.';
    }
    if (!mapApi) {
      return;
    }
    const position = { lat: lat, lng: lng };
    mapApi.marker.setPosition(position);
    mapApi.marker.setMap(mapApi.map);
    mapApi.hasPoint = true;
    if (root.dataset.mode === 'driver' && root.dataset.leg) {
      scheduleLeg(lat, lng);
      return;
    }
    refreshRemaining(lat, lng);
    mapApi.map.panTo(position);
    if (mapApi.map.getZoom() < 14) {
      mapApi.map.setZoom(15);
    }
  }

  const distanceNode = document.getElementById('trip-distance');
  const remainingNode = document.getElementById('trip-remaining');
  let routeMeters = null;
  let remainingAt = 0;
  let remainingFrom = null;
  let remainingBusy = false;

  function formatKm(meters) {
    const km = meters / 1000;
    if (km < 0.1) {
      return '0 km';
    }
    return (km < 10 ? km.toFixed(1) : String(Math.round(km))) + ' km';
  }

  function movedMeters(from, lat, lng) {
    const radius = 6371000;
    const dLat = (lat - from.lat) * Math.PI / 180;
    const dLng = (lng - from.lng) * Math.PI / 180;
    const a = Math.sin(dLat / 2) ** 2
      + Math.cos(from.lat * Math.PI / 180) * Math.cos(lat * Math.PI / 180) * Math.sin(dLng / 2) ** 2;
    return 2 * radius * Math.asin(Math.min(1, Math.sqrt(a)));
  }

  async function roadMeters(origin, destination) {
    const { Route } = await google.maps.importLibrary('routes');
    const { routes } = await Route.computeRoutes({
      origin: origin,
      destination: destination,
      travelMode: 'DRIVING',
      fields: ['distanceMeters'],
    });
    const meters = routes && routes[0] ? routes[0].distanceMeters : null;
    return Number.isFinite(meters) ? meters : null;
  }

  async function showRouteDistance() {
    if (!distanceNode || routeMeters !== null || !root.dataset.pickup || !root.dataset.destination) {
      return;
    }
    routeMeters = 0;
    try {
      const meters = await roadMeters(
        root.dataset.pickup + ', Sri Lanka',
        root.dataset.destination + ', Sri Lanka'
      );
      routeMeters = meters;
      distanceNode.textContent = meters === null ? '—' : formatKm(meters);
    } catch (error) {
      routeMeters = null;
      distanceNode.textContent = '—';
    }
  }

  async function refreshRemaining(lat, lng) {
    if (!remainingNode || remainingBusy || !root.dataset.destination || !window.google) {
      return;
    }
    const now = Date.now();
    if (remainingFrom && now - remainingAt < 60000 && movedMeters(remainingFrom, lat, lng) < 400) {
      return;
    }
    remainingBusy = true;
    remainingAt = now;
    remainingFrom = { lat: lat, lng: lng };
    try {
      const meters = await roadMeters({ lat: lat, lng: lng }, root.dataset.destination + ', Sri Lanka');
      remainingNode.textContent = meters === null ? '—' : formatKm(meters);
    } catch (error) {
      remainingNode.textContent = '—';
    } finally {
      remainingBusy = false;
    }
  }

  function applyPoint(data) {
    if (!data || !data.ok) {
      return;
    }
    root.dataset.status = data.status || '';
    if (!data.waiting && Number.isFinite(data.latitude) && Number.isFinite(data.longitude)) {
      place(data.latitude, data.longitude, data.recorded_at || '');
    }
    if (root.dataset.mode !== 'driver' && data.status && data.status !== 'IN_PROGRESS') {
      if (note) {
        note.textContent = data.status === 'COMPLETED'
          ? 'This trip has ended. The marker shows the last shared location.'
          : 'Location is shared only while the trip is in progress.';
      }
      if (pollTimer) {
        window.clearInterval(pollTimer);
        pollTimer = 0;
      }
    }
  }

  async function poll() {
    if (!root.dataset.pointUrl || root.dataset.status !== 'IN_PROGRESS') {
      return;
    }
    try {
      const response = await fetch(root.dataset.pointUrl, {
        headers: { Accept: 'application/json' },
        cache: 'no-store',
      });
      applyPoint(await response.json());
    } catch (error) {
      showAlert('The latest location could not be loaded.', 'warning');
    }
  }

  function readPosition() {
    return new Promise(function (resolve, reject) {
      if (!navigator.geolocation) {
        reject(new Error('This browser cannot share a location.'));
        return;
      }
      navigator.geolocation.getCurrentPosition(resolve, function (error) {
        if (error && error.code === 1) {
          reject(new Error('Allow location access in the browser to share this trip.'));
          return;
        }
        reject(new Error('The browser could not read a location. Try again.'));
      }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 5000 });
    });
  }

  async function sendPosition() {
    if (busy || !root.dataset.updateUrl) {
      return;
    }
    busy = true;
    showAlert('', 'error');
    try {
      const position = await readPosition();
      const body = new FormData();
      body.set('csrf_token', root.dataset.csrf || '');
      body.set('trip_id', root.dataset.tripId || '');
      body.set('latitude', String(position.coords.latitude));
      body.set('longitude', String(position.coords.longitude));
      const response = await fetch(root.dataset.updateUrl, { method: 'POST', body: body });
      const data = await response.json();
      if (!data.ok) {
        showAlert(data.message || 'The location could not be saved.', 'error');
        showRetry();
        if ((data.message || '').indexOf('in progress') !== -1) {
          stopSharing();
        }
        return;
      }
      applyPoint(data);
      if (note && root.dataset.mode === 'driver' && root.dataset.leg !== 'pickup') {
        note.textContent = 'Sharing your location. The line runs from your current location to the destination.';
      }
      showRetry(false);
    } catch (error) {
      showAlert(error && error.message ? error.message : 'The location could not be saved.', 'error');
      showRetry();
    } finally {
      busy = false;
    }
  }

  function stopSharing() {
    sharing = false;
    if (shareTimer) {
      window.clearInterval(shareTimer);
      shareTimer = 0;
    }
  }

  function showRetry(show) {
    const retry = document.getElementById('share-location');
    if (retry) {
      retry.hidden = show === false;
    }
  }

  function beginSharing() {
    if (sharing) {
      return;
    }
    sharing = true;
    sendPosition();
    shareTimer = window.setInterval(sendPosition, 20000);
  }

  const share = document.getElementById('share-location');
  if (share) {
    share.addEventListener('click', function () {
      share.hidden = true;
      if (!sharing) {
        beginSharing();
        return;
      }
      sendPosition();
    });
  }
  if (root.dataset.mode === 'driver' && root.dataset.auto === '1') {
    beginSharing();
  }

  window.tourrideMapReady = function () {
    if (!window.google || !google.maps) {
      return;
    }
    const lat = parseFloat(root.dataset.lat);
    const lng = parseFloat(root.dataset.lng);
    const hasPoint = Number.isFinite(lat) && Number.isFinite(lng);
    const navigating = root.dataset.mode === 'preview'
      ? !!(root.dataset.pickup && root.dataset.destination)
      : root.dataset.mode === 'driver' && !!root.dataset.leg;
    const center = hasPoint ? { lat: lat, lng: lng } : { lat: 7.2906, lng: 80.6337 };
    const options = {
      center: navigating ? { lat: 7.2906, lng: 80.6337 } : center,
      zoom: navigating ? 8 : (hasPoint ? 15 : 7),
      mapTypeControl: false,
      streetViewControl: false,
      fullscreenControl: false,
    };
    if (navigating) {
      options.mapId = 'DEMO_MAP_ID';
      options.renderingType = 'VECTOR';
    }
    const map = new google.maps.Map(root, options);
    mapApi = {
      map: map,
      marker: new google.maps.Marker({
        map: hasPoint ? map : null,
        position: center,
        title: root.dataset.mode === 'driver' ? 'Your location' : 'Driver',
      }),
      hasPoint: hasPoint,
    };
    if (root.dataset.mode === 'preview') {
      drawRoute(map);
    }
    if (root.dataset.mode === 'driver' && root.dataset.leg) {
      if (hasPoint) {
        drawLeg({ lat: lat, lng: lng });
      } else {
        readPosition().then(function (position) {
          const here = { lat: position.coords.latitude, lng: position.coords.longitude };
          mapApi.marker.setPosition(here);
          mapApi.marker.setMap(map);
          mapApi.hasPoint = true;
          drawLeg(here);
        }).catch(function (error) {
          showAlert(error && error.message ? error.message : 'Allow location access to show the route to the pickup.', 'warning');
        });
      }
    }
    showRouteDistance();
    if (hasPoint && remainingNode) {
      refreshRemaining(lat, lng);
    }
  };

  function latRad(lat) {
    const sin = Math.sin((lat * Math.PI) / 180);
    const rad = Math.log((1 + sin) / (1 - sin)) / 2;
    return Math.max(Math.min(rad, Math.PI), -Math.PI) / 2;
  }

  function fitRoute(map, bounds) {
    if (!bounds || bounds.isEmpty()) {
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

  let legToken = 0;
  let legAt = 0;
  let legFrom = null;
  let legLines = [];
  let legMarker = null;

  function clearLeg() {
    legLines.forEach(function (line) {
      line.setMap(null);
    });
    legLines = [];
    if (legMarker) {
      legMarker.setMap(null);
      legMarker = null;
    }
  }

  function scheduleLeg(lat, lng) {
    if (!mapApi || root.dataset.mode !== 'driver' || !root.dataset.leg) {
      return;
    }
    const now = Date.now();
    if (legFrom && now - legAt < 60000 && movedMeters(legFrom, lat, lng) < 500) {
      return;
    }
    legAt = now;
    legFrom = { lat: lat, lng: lng };
    drawLeg({ lat: lat, lng: lng });
  }

  async function drawLeg(origin) {
    if (!mapApi || root.dataset.mode !== 'driver' || !root.dataset.leg) {
      return;
    }
    const place = root.dataset.leg === 'pickup' ? root.dataset.pickup : root.dataset.destination;
    if (!place || !origin) {
      return;
    }
    const token = ++legToken;
    try {
      const { Route } = await google.maps.importLibrary('routes');
      const { routes } = await Route.computeRoutes({
        origin: origin,
        destination: place + ', Sri Lanka',
        travelMode: 'DRIVING',
        fields: ['path'],
      });
      if (token !== legToken) {
        return;
      }
      const route = routes && routes[0];
      const path = route && route.path;
      if (!path || !path.length) {
        return;
      }
      clearLeg();
      legLines = route.createPolylines();
      const bounds = new google.maps.LatLngBounds();
      bounds.extend(origin);
      legLines.forEach(function (line) {
        line.setMap(mapApi.map);
      });
      path.forEach(function (point) {
        bounds.extend(point);
      });
      legMarker = new google.maps.Marker({
        map: mapApi.map,
        position: path[path.length - 1],
        label: root.dataset.leg === 'pickup' ? 'P' : 'B',
        title: place,
      });
      fitRoute(mapApi.map, bounds);
      if (note) {
        note.textContent = root.dataset.leg === 'pickup'
          ? 'The line runs from your current location to the pickup.'
          : 'The line runs from your current location to the destination.';
      }
      root.dataset.route = 'OK';
    } catch (error) {
      if (token === legToken && note) {
        note.textContent = 'The route from your current location could not be drawn.';
      }
    }
  }

  async function drawRoute(map) {
    if (!root.dataset.pickup || !root.dataset.destination || !google.maps.importLibrary) {
      showRoute(map);
      return;
    }
    try {
      const { Route } = await google.maps.importLibrary('routes');
      const { routes } = await Route.computeRoutes({
        origin: root.dataset.pickup + ', Sri Lanka',
        destination: root.dataset.destination + ', Sri Lanka',
        travelMode: 'DRIVING',
        fields: ['path'],
      });
      const route = routes && routes[0];
      const path = route && route.path;
      if (!route || !path || !path.length) {
        throw new Error('No route');
      }
      route.createPolylines().forEach(function (line) {
        line.setMap(map);
      });
      const bounds = new google.maps.LatLngBounds();
      path.forEach(function (point) {
        bounds.extend(point);
      });
      fitRoute(map, bounds);
      new google.maps.Marker({ map: map, position: path[0], label: 'A', title: root.dataset.pickup });
      new google.maps.Marker({ map: map, position: path[path.length - 1], label: 'B', title: root.dataset.destination });
      root.dataset.route = 'OK';
    } catch (error) {
      root.dataset.route = 'FAIL';
      if (note && root.dataset.mode !== 'driver') {
        note.textContent = 'Pickup and destination for this booking.';
      }
      showRoute(map);
    }
  }

  function showRoute(map) {
    if (!google.maps.Geocoder) {
      return;
    }
    const geocoder = new google.maps.Geocoder();
    const bounds = new google.maps.LatLngBounds();
    const places = [
      { address: root.dataset.pickup || '', label: 'A' },
      { address: root.dataset.destination || '', label: 'B' },
    ];
    let pending = 0;
    places.forEach(function (place) {
      if (!place.address) {
        return;
      }
      pending += 1;
      geocoder.geocode({ address: place.address + ', Sri Lanka' }, function (results, status) {
        pending -= 1;
        if (status === 'OK' && results[0]) {
          const position = results[0].geometry.location;
          new google.maps.Marker({ map: map, position: position, label: place.label, title: place.address });
          bounds.extend(position);
        }
        if (pending === 0 && !bounds.isEmpty()) {
          map.fitBounds(bounds);
        }
      });
    });
  }

  if (root.dataset.mode === 'viewer' && root.dataset.status === 'IN_PROGRESS' && root.dataset.pointUrl) {
    pollTimer = window.setInterval(poll, 15000);
  }
})();
