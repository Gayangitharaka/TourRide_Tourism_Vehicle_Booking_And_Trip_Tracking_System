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
    mapApi.map.panTo(position);
    if (!mapApi.hasPoint) {
      mapApi.map.setZoom(15);
      mapApi.hasPoint = true;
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
      if (note && root.dataset.mode === 'driver') {
        note.textContent = 'Sharing your location.';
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
    const center = hasPoint ? { lat: lat, lng: lng } : { lat: 7.2906, lng: 80.6337 };
    const map = new google.maps.Map(root, {
      center: center,
      zoom: hasPoint ? 15 : 7,
      mapTypeControl: false,
      streetViewControl: false,
      fullscreenControl: false,
    });
    mapApi = {
      map: map,
      marker: new google.maps.Marker({ map: hasPoint ? map : null, position: center }),
      hasPoint: hasPoint,
    };
    if (root.dataset.mode === 'preview') {
      drawRoute(map);
    }
  };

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
      map.fitBounds(bounds, 48);
      new google.maps.Marker({ map: map, position: path[0], label: 'A', title: root.dataset.pickup });
      new google.maps.Marker({ map: map, position: path[path.length - 1], label: 'B', title: root.dataset.destination });
      root.dataset.route = 'OK';
    } catch (error) {
      root.dataset.route = 'FAIL';
      if (note) {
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
