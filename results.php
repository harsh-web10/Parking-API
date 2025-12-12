<?php
$location = $_GET['location'] ?? '';
$lat = $_GET['lat'] ?? '';
$lng = $_GET['lng'] ?? '';

if (!$lat || !$lng) {
    die("<h2>No location coordinates received!</h2>");
}

// Fetch only paid parking from OSM
$overpassUrl = "https://overpass-api.de/api/interpreter?data=" . urlencode("
    [out:json];
    (
      node['amenity'='parking']['fee'='yes'](around:2500,$lat,$lng);
      way['amenity'='parking']['fee'='yes'](around:2500,$lat,$lng);
    );
    out center;
");

$json = file_get_contents($overpassUrl);
$data = json_decode($json, true);
$parkings = $data['elements'] ?? [];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Parking Results</title>

    <!-- Bootstrap -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">

    <!-- Leaflet -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />

    <style>
        body { background: #f5f7fa; font-family: 'Inter', sans-serif; }
        #map { height: 100vh; width: 100%; position: sticky; top: 0; }

        .parking-card {
            background: #fff; 
            border-radius: 12px; 
            padding: 18px; 
            margin-bottom: 18px; 
            border: 1px solid #e0e0e0;
            transition: .25s;
            cursor: pointer;
        }
        .parking-card:hover, .parking-card.active {
            border-color: #007bff;
            box-shadow: 0 4px 15px rgba(0,0,0,.08);
        }

        .price-circle {
            background: #007bff;
            color: white; 
            padding: 8px 14px; 
            border-radius: 25px;
            font-size: 18px;
            font-weight: 600;
        }

        .badge-tag {
            font-size: 12px;
            background: #eef4ff;
            padding: 4px 10px;
            border-radius: 6px;
            color: #0052cc;
        }

        .scroll-list {
            height: 100vh;
            overflow-y: scroll;
            padding-right: 10px;
        }

        .map-price-pin {
            background: #fff;
            padding: 6px 10px;
            border-radius: 20px;
            border: 2px solid #007bff;
            font-weight: bold;
        }
        .book-btn {
    background: #0066ff;
    color: #fff;
    border: none;
    padding: 10px 22px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 15px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: 0.25s;
    text-decoration: none;
}

.book-btn:hover {
    background: #004ecc;
    color: #fff;
    transform: translateY(-2px);
}

.book-btn svg {
    width: 18px;
    height: 18px;
    stroke: #fff;
}

    </style>
</head>

<body>
<div class="container-fluid">
    <div class="row">

        <!-- LEFT SIDE – LIST -->
        <div class="col-md-5 col-lg-4 scroll-list">

            <h4 class="mt-3">Parking near <?= htmlspecialchars($location) ?></h4>
            <p class="text-muted">SpotHero-style parking results</p>

            <?php 
            $i = 0;
            foreach ($parkings as $p):

                $name = htmlspecialchars($p['tags']['name'] ?? 'Paid Parking');
                $plat = $p['lat'] ?? $p['center']['lat'];
                $plng = $p['lon'] ?? $p['center']['lon'];

                $distance = rand(1, 8) / 10; // 0.1 – 0.8 miles
                $price = rand(6, 40);        // Fake daily rate for UI like SpotHero
                $rating = rand(35, 50) / 10; // 3.5 – 5.0 stars
            ?>

<div class="parking-card" id="card-<?= $i ?>">
    <div class="d-flex justify-content-between">
        <div onclick="focusMarker(<?= $i ?>)" style="cursor:pointer;">
            <h5><?= $name ?></h5>
            <span class="badge-tag">Paid Parking</span>
            <p class="text-muted mt-1"><?= $distance ?> miles to destination</p>
            <p class="text-warning">⭐ <?= $rating ?></p>
        </div>

        <div class="text-end">
            <div class="price-circle">$<?= $price ?></div>
            <small class="text-muted">/day</small>
        </div>
    </div>

    <!-- BOOK NOW BUTTON -->
    <div class="mt-3">
        <a href="checkout.php?id=<?= $i ?>&lat=<?= $plat ?>&lng=<?= $plng ?>" class="book-btn">
            Book Now
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6" />
            </svg>
        </a>
    </div>
</div>


            <?php 
                $i++;
            endforeach;
            ?>
        </div>

        <!-- RIGHT SIDE – MAP -->
        <div class="col-md-7 col-lg-8 p-0">
            <div id="map"></div>
        </div>

    </div>
</div>

<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script>
var map = L.map('map').setView([<?= $lat ?>, <?= $lng ?>], 14);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 20 }).addTo(map);

var markers = [];

<?php
$i = 0;
foreach ($parkings as $p):

    $name = addslashes($p['tags']['name'] ?? 'Paid Parking');
    $plat = $p['lat'] ?? $p['center']['lat'];
    $plng = $p['lon'] ?? $p['center']['lon'];
    $price = rand(6, 40);
?>

// Custom price circle marker
var priceIcon = L.divIcon({
    className: "map-price-pin",
    html: "$<?= $price ?>"
});

var m<?= $i ?> = L.marker([<?= $plat ?>, <?= $plng ?>], { icon: priceIcon }).addTo(map);

m<?= $i ?>.on("click", function() {
    highlightCard(<?= $i ?>);
});

markers.push(m<?= $i ?>);

<?php
$i++;
endforeach;
?>

// Highlight card on marker click
function highlightCard(id) {
    document.querySelectorAll(".parking-card").forEach(el => el.classList.remove("active"));
    let card = document.getElementById("card-" + id);
    card.classList.add("active");
    card.scrollIntoView({ behavior: "smooth", block: "center" });
}

// Card click → focus map
function focusMarker(id) {
    map.setView(markers[id].getLatLng(), 17);
    highlightCard(id);
}
</script>

</body>
</html>
