(function () {
  var dataEl = document.getElementById('tp-data');
  if (!dataEl) return;

  var data;
  try {
    data = JSON.parse(dataEl.textContent || '{}');
  } catch (e) {
    return;
  }

  var routes = Array.isArray(data.routes) ? data.routes : [];
  var lanes = Array.isArray(data.lanes) ? data.lanes : [];

  function money(n) {
    try {
      return new Intl.NumberFormat('en-LK').format(Math.round(n));
    } catch (e) {
      return String(Math.round(n));
    }
  }

  function norm(value) {
    return String(value || '').trim().toLowerCase().replace(/\s+/g, ' ');
  }

  function findRoute(from, to) {
    var a = norm(from);
    var b = norm(to);
    for (var i = 0; i < routes.length; i++) {
      if (norm(routes[i].from) === a && norm(routes[i].to) === b) return routes[i];
    }
    return null;
  }

  function findLane(to) {
    var value = norm(to);
    if (!value) return null;
    var sri = ['colombo', 'kandy', 'galle', 'nuwara eliya', 'negombo', 'trincomalee', 'ella', 'jaffna', 'anuradhapura', 'sri lanka'];
    for (var i = 0; i < lanes.length; i++) {
      var label = norm(lanes[i].label);
      var dest = norm(lanes[i].to);
      if (value === dest || value === label || label.indexOf(value) !== -1 || dest.indexOf(value) !== -1) {
        return lanes[i];
      }
    }
    if (sri.indexOf(value) !== -1) {
      for (var j = 0; j < lanes.length; j++) {
        if (norm(lanes[j].to) === 'sri lanka') return lanes[j];
      }
    }
    if (value === 'uk' || value === 'london' || value === 'england') {
      for (var k = 0; k < lanes.length; k++) {
        if (norm(lanes[k].to) === 'united kingdom') return lanes[k];
      }
    }
    if (value === 'dubai' || value === 'abu dhabi') {
      for (var n = 0; n < lanes.length; n++) {
        if (norm(lanes[n].to) === 'uae') return lanes[n];
      }
    }
    return null;
  }

  function show(el, html, warn) {
    el.hidden = false;
    el.classList.toggle('is-warn', !!warn);
    el.innerHTML = html;
  }

  var travelForm = document.getElementById('tp-travel-form');
  var travelResult = document.getElementById('tp-travel-result');
  if (travelForm && travelResult) {
    travelForm.addEventListener('submit', function (event) {
      event.preventDefault();
      if (!travelForm.reportValidity()) return;
      var from = document.getElementById('tp-from').value;
      var to = document.getElementById('tp-to').value;
      var date = document.getElementById('tp-date').value;
      var passengers = parseInt(document.getElementById('tp-passengers').value, 10) || 1;
      var route = findRoute(from, to);
      if (!route) {
        show(travelResult, '<strong>No published coach fare for this route.</strong> Try Colombo to Kandy, Nuwara Eliya, Galle, Negombo, or Trincomalee.', true);
        return;
      }
      var total = route.price * passengers;
      show(travelResult, '<strong>' + route.from + ' → ' + route.to + '</strong>Coach on ' + date + ' for ' + passengers + ' passenger' + (passengers > 1 ? 's' : '') + '. From LKR ' + money(route.price) + ' each, LKR ' + money(total) + ' total.');
    });
  }

  var parcelForm = document.getElementById('tp-parcel-form');
  var parcelResult = document.getElementById('tp-parcel-result');
  if (parcelForm && parcelResult) {
    parcelForm.addEventListener('submit', function (event) {
      event.preventDefault();
      if (!parcelForm.reportValidity()) return;
      var from = document.getElementById('tp-p-from').value.trim();
      var to = document.getElementById('tp-p-to').value;
      var type = document.getElementById('tp-type').value;
      var weight = parseFloat(String(document.getElementById('tp-weight').value).replace(',', '.'));
      var lane = findLane(to);
      if (!lane || !isFinite(weight) || weight <= 0) {
        show(parcelResult, '<strong>No published fare for that destination.</strong> Use Sri Lanka, UAE, United Kingdom, Maldives, or Singapore.', true);
        return;
      }
      var extraKg = Math.max(0, weight - 1);
      var total = lane.price + extraKg * lane.extra;
      show(parcelResult, '<strong>' + lane.label + ' · ' + type + '</strong>' + from + ' to ' + lane.to + ', ' + weight + ' kg. From LKR ' + money(lane.price) + ' for the first kg' + (extraKg ? ', plus LKR ' + money(lane.extra) + ' per extra kg' : '') + '. Estimated LKR ' + money(total) + '.');
    });
  }

  document.querySelectorAll('.tp-viewall').forEach(function (button) {
    button.addEventListener('click', function () {
      var id = button.getAttribute('data-tp-more') === 'lanes' ? 'tp-lanes' : 'tp-routes';
      var grid = document.getElementById(id);
      if (!grid) return;
      var open = grid.classList.toggle('is-open');
      var label = button.getAttribute('data-tp-more') === 'lanes' ? 'destinations' : 'routes';
      button.innerHTML = (open ? 'Show fewer ' + label : 'View all ' + label) + ' <i class="bi bi-arrow-right" aria-hidden="true"></i>';
    });
  });

  document.querySelectorAll('.tp-route .tp-go').forEach(function (button) {
    button.addEventListener('click', function () {
      var card = button.closest('.tp-route');
      document.getElementById('tp-from').value = card.getAttribute('data-from') || '';
      document.getElementById('tp-to').value = card.getAttribute('data-to') || '';
      document.getElementById('book-travel').scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
  });

  document.querySelectorAll('.tp-lane .tp-go').forEach(function (button) {
    button.addEventListener('click', function () {
      var card = button.closest('.tp-lane');
      document.getElementById('tp-p-to').value = card.getAttribute('data-to') || '';
      document.getElementById('send-parcel').scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
  });
})();
