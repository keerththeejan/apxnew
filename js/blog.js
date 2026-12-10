(function () {
  var board = document.querySelector("[data-blog-board]");
  if (!board) return;

  var featured = board.querySelector("[data-blog-featured]");
  var grid = board.querySelector("[data-blog-grid]");
  var pool = board.querySelector("[data-blog-pool]");
  var empty = board.querySelector("[data-blog-empty]");
  var latest = board.querySelector("[data-blog-latest]");
  var search = document.getElementById("blog-search-input");
  var sort = document.getElementById("blog-sort");
  var cards = Array.prototype.slice.call(board.querySelectorAll(".blog-card"));
  var buttons = Array.prototype.slice.call(document.querySelectorAll("[data-blog-category]"));
  var category = board.getAttribute("data-active-category") || "all";

  function text(value) {
    return (value || "").toString().trim().toLowerCase();
  }

  function apply(pushUrl) {
    var q = text(search && search.value);
    var mode = sort ? sort.value : "latest";
    var matched = cards.filter(function (card) {
      var cat = card.getAttribute("data-category") || "";
      var hay = card.getAttribute("data-search") || "";
      if (category !== "all" && cat !== category) return false;
      if (q && hay.indexOf(q) === -1) return false;
      return true;
    });

    matched.sort(function (a, b) {
      if (mode === "rating") {
        var byRating = (parseFloat(b.getAttribute("data-rating")) || 0) - (parseFloat(a.getAttribute("data-rating")) || 0);
        if (byRating !== 0) return byRating;
      }
      var da = parseInt(a.getAttribute("data-date") || "0", 10);
      var db = parseInt(b.getAttribute("data-date") || "0", 10);
      return mode === "oldest" ? da - db : db - da;
    });

    featured.replaceChildren();
    grid.replaceChildren();
    matched.forEach(function (card, index) {
      (index === 0 ? featured : grid).appendChild(card);
    });
    cards.forEach(function (card) {
      if (matched.indexOf(card) === -1) pool.appendChild(card);
    });

    empty.hidden = matched.length !== 0;
    latest.hidden = matched.length < 2;

    if (pushUrl) {
      var params = new URLSearchParams();
      if (category !== "all") params.set("category", category);
      if (q) params.set("q", q);
      if (mode !== "latest") params.set("sort", mode);
      var next = window.location.pathname + (params.toString() ? "?" + params.toString() : "");
      window.history.replaceState(null, "", next);
    }
  }

  buttons.forEach(function (button) {
    button.addEventListener("click", function (event) {
      event.preventDefault();
      category = button.getAttribute("data-blog-category") || "all";
      buttons.forEach(function (item) {
        var on = item === button;
        item.classList.toggle("is-active", on);
        item.setAttribute("aria-pressed", on ? "true" : "false");
      });
      apply(true);
    });
  });

  if (search) {
    search.addEventListener("input", function () {
      apply(true);
    });
    var form = search.form;
    if (form) {
      form.addEventListener("submit", function (event) {
        event.preventDefault();
        apply(true);
      });
    }
  }

  if (sort) {
    sort.addEventListener("change", function () {
      apply(true);
    });
  }
})();
