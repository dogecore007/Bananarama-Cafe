<?php
session_start();


if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bananarama Cafe - Live Order Tracking</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
        #map { height: 450px; width: 100%; border-radius: 0.75rem; box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2); }
        .map-icon { transform: rotate(0deg); transition: transform 0.5s; }
        .rider-icon .map-icon { animation: pulse 1.5s infinite; }
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(255, 82, 82, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(255, 82, 82, 0); }
            100% { box-shadow: 0 0 0 0 rgba(255, 82, 82, 0); }
        }
        .traffic-slow { background-color: #FFEB3B !important; }
        .traffic-stop { background-color: #F00 !important; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen p-4 sm:p-8">

    <div class="max-w-4xl mx-auto bg-white p-6 rounded-xl shadow-2xl border-t-4 border-yellow-500">
        
        <header class="text-center mb-8">
            <h1 class="text-3xl font-extrabold text-gray-800">Bananarama Cafe <span class="text-yellow-500">Delivery Tracker</span></h1>
            <p class="text-gray-500 mt-1">Order #BANA-<?php echo substr(md5($_SESSION['user_id'] . date('Ymd')), 0, 6); ?> is on the way!</p>
        </header>

        <div class="bg-gray-50 p-4 mb-6 rounded-lg shadow-inner flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <span class="text-3xl text-yellow-500">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z" />
                        <path fill-rule="evenodd" d="M4 5a2 2 0 012-2 3 3 0 003 3h2a3 3 0 003-3 2 2 0 012 2v11a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm3 4a1 1 0 000 2h.01a1 1 0 100-2H7zm3 0a1 1 0 000 2h3a1 1 0 100-2h-3zm-3 4a1 1 0 000 2h.01a1 1 0 100-2H7zm3 0a1 1 0 000 2h3a1 1 0 100-2h-3z" clip-rule="evenodd" />
                    </svg>
                </span>
                <div>
                    <p class="text-sm font-semibold text-gray-600">STATUS</p>
                    <p id="tracking-status" class="text-lg font-bold text-green-600 transition-colors duration-500">Preparing for pickup...</p>
                </div>
            </div>
            <div class="text-right">
                <p class="text-sm font-semibold text-gray-600">ETA</p>
                <p class="text-2xl font-extrabold text-red-500"><span id="eta-minutes">?</span> <span class="text-lg">min</span></p>
            </div>
        </div>

        <div id="map"></div>
        
        <div class="mt-6 text-center">
            <a href="index.php" class="inline-flex items-center justify-center px-6 py-3 border border-transparent text-base font-medium rounded-md text-white shadow-md transition-all duration-200" style="background-color: #5d4037;">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2.586l.293.293A1 1 0 0010 15h4a1 1 0 00.707-.293l.293-.293V17a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293-.293a1 1 0 000-1.414l-7-7z" />
                </svg>
                Back to Menu
            </a>
        </div>

    </div>

    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            
            const initialCoords = [14.5995, 120.9842];
            const map = L.map('map').setView(initialCoords, 14); 

            L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
                maxZoom: 20,
                attribution: 'Map data &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors, &copy; <a href="https://carto.com/attributions">CARTO</a>',
                subdomains: 'abcd'
            }).addTo(map);

            const cafeLocation = [14.5770, 120.9900]; 
            const customerLocation = [14.5850, 120.9990]; 

            const routeCoordinates = [
                cafeLocation,
                [14.5785, 120.9905], 
                [14.5800, 120.9920], 
                [14.5815, 120.9940], 
                [14.5825, 120.9965], 
                [14.5835, 120.9980],
                customerLocation
            ];

            const createCustomIcon = (className, htmlContent, anchor = [24, 24]) => {
                return L.divIcon({
                    className: className,
                    html: htmlContent,
                    iconSize: [48, 48],
                    iconAnchor: anchor
                });
            };

            L.marker(cafeLocation, {
                icon: createCustomIcon('cafe-icon', '<div class="bg-yellow-500 p-2 rounded-full shadow-lg border-2 border-white text-white font-bold text-xs">CAFE</div>', [30, 12])
            }).addTo(map).bindPopup("Bananarama Cafe - Order Ready for Pickup").openPopup();

            L.marker(customerLocation, {
                icon: createCustomIcon('customer-icon', '<div class="bg-green-600 p-2 rounded-full shadow-lg border-2 border-white text-white font-bold text-xs">YOU</div>', [20, 12])
            }).addTo(map).bindPopup("Your Delivery Location");

            const riderMarker = L.marker(cafeLocation, {
                icon: createCustomIcon('rider-icon', '<div id="rider-map-icon" class="map-icon flex items-center justify-center bg-red-500 p-2 rounded-full shadow-xl border-4 border-white"><svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white" viewBox="0 0 20 20" fill="currentColor"><path d="M10 2a8 8 0 00-8 8c0 2.458.944 4.708 2.5 6.42A7.96 7.96 0 0010 18a8 8 0 008-8 8 8 0 00-8-8zm0 13a3 3 0 100-6 3 3 0 000 6z" /><path d="M10 4a1 1 0 00-1 1v3a1 1 0 102 0V5a1 1 0 00-1-1z" /></svg></div>', [24, 24])
            }).addTo(map).bindPopup("Your Rider is on the move!");

            
            const bounds = L.latLngBounds(cafeLocation, customerLocation);
            map.fitBounds(bounds.pad(0.3));

            const routePolyline = L.polyline(routeCoordinates, {
                color: '#5d4037', 
                weight: 6,
                opacity: 0.8,
                lineCap: 'round'
            }).addTo(map);

            const stepsPerSegment = 100;
            const totalWaypoints = routeCoordinates.length;
            let currentWaypointIndex = 0;
            let currentSubstep = 0;
            let animationIntervalMs = 100;
            let eta = 18; 
            const statusText = document.getElementById('tracking-status');
            const etaSpan = document.getElementById('eta-minutes');
            etaSpan.textContent = eta;
            const riderIconElement = document.getElementById('rider-map-icon');
            let lastLat = cafeLocation[0];
            let lastLng = cafeLocation[1];

            const interpolate = (start, end, fraction) => {
                const lat = start[0] + (end[0] - start[0]) * fraction;
                const lng = start[1] + (end[1] - start[1]) * fraction;
                return [lat, lng];
            };
            
            const applyTraffic = (index) => {
                if (index === 2) {
                    animationIntervalMs = 250;
                    statusText.textContent = "Heavy traffic ahead. Minor delay.";
                    statusText.classList.remove('text-yellow-600', 'text-green-600');
                    statusText.classList.add('text-orange-600');
                    riderIconElement.classList.add('traffic-slow');
                } else if (index === 4) {
                    animationIntervalMs = 400;
                    statusText.textContent = "Stopped at a red light.";
                    riderIconElement.classList.remove('traffic-slow');
                    riderIconElement.classList.add('traffic-stop');
                } else {
                    animationIntervalMs = 100;
                    riderIconElement.classList.remove('traffic-slow', 'traffic-stop');
                    if(index > 0 && index < totalWaypoints - 1) {
                        statusText.textContent = "In transit...";
                        statusText.classList.remove('text-orange-600');
                        statusText.classList.add('text-yellow-600');
                    }
                }
                
                if (simulationTimer) {
                    clearInterval(simulationTimer);
                    simulationTimer = setInterval(updateSimulation, animationIntervalMs);
                }
            };
            
            const getBearing = (lat1, lon1, lat2, lon2) => {
                const dLon = (lon2 - lon1);
                const y = Math.sin(dLon) * Math.cos(lat2);
                const x = Math.cos(lat1) * Math.sin(lat2) - Math.sin(lat1) * Math.cos(lat2) * Math.cos(dLon);
                const brng = Math.atan2(y, x);
                return (brng * 180 / Math.PI + 360) % 360;
            };

            const updateSimulation = () => {
                
                if (currentWaypointIndex >= totalWaypoints - 1) {
                    clearInterval(simulationTimer);
                    riderMarker.setLatLng(routeCoordinates[totalWaypoints - 1]);
                    statusText.textContent = "Delivered! Enjoy your blend! 🥤";
                    statusText.classList.remove('text-orange-600', 'text-yellow-600', 'text-red-600');
                    statusText.classList.add('text-green-600');
                    etaSpan.textContent = '0';
                    map.removeLayer(routePolyline); 
                    map.panTo(routeCoordinates[totalWaypoints - 1]);
                    return;
                }

                const startCoord = routeCoordinates[currentWaypointIndex];
                const endCoord = routeCoordinates[currentWaypointIndex + 1];
                
                const fraction = currentSubstep / stepsPerSegment;
                
                const newCoord = interpolate(startCoord, endCoord, fraction);

                const newLat = newCoord[0];
                const newLng = newCoord[1];
                
                const bearing = getBearing(L.latLng(lastLat, lastLng).lat, L.latLng(lastLat, lastLng).lng, newLat, newLng);
                riderIconElement.style.transform = `rotate(${bearing}deg)`;

                riderMarker.setLatLng(newCoord);
                
                lastLat = newLat;
                lastLng = newLng;
                
                if (currentSubstep % 20 === 0 && eta > 1) {
                    etaSpan.textContent = --eta;
                }

                currentSubstep++;

                if (currentSubstep > stepsPerSegment) {
                    currentWaypointIndex++;
                    currentSubstep = 0;
                    
                    applyTraffic(currentWaypointIndex);
                    
                    if (currentWaypointIndex === 1) {
                        statusText.textContent = "Rider has picked up the order and is moving!";
                        statusText.classList.remove('text-green-600');
                        statusText.classList.add('text-yellow-600');
                    } else if (currentWaypointIndex === totalWaypoints - 1) {
                        statusText.textContent = "Arriving Soon! Rider is almost at your location.";
                        statusText.classList.remove('text-yellow-600');
                        statusText.classList.add('text-orange-600');
                    }
                }
            };

            let simulationTimer = setInterval(updateSimulation, animationIntervalMs);
        });
    </script>
</body>
</html>