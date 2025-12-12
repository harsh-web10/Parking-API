// Store selected location coords
        let selectedLat = null;
        let selectedLng = null;
        let selectedLocation = null;

        // Initialize date pickers with today's date
        const today = new Date().toISOString().split('T')[0];
        const tomorrow = new Date(Date.now() + 86400000).toISOString().split('T')[0];

        document.getElementById('checkInDate').value = today;
        document.getElementById('checkOutDate').value = tomorrow;
        document.getElementById('checkInDate').min = today;
        document.getElementById('checkOutDate').min = today;

        // Nominatim Autocomplete using free OSM data
        $('#locationInput').autocomplete({
            source: function (request, response) {
                const query = request.term;

                if (query.length < 1) {
                    response([]);
                    return;
                }

                // Using Geoapify (free, CORS-enabled - 3000 requests/day)
                // Get your free API key from https://geoapify.com/sign-up/
                const GEOAPIFY_API_KEY = '11ea7040956d4e5aac8f52bc6b46aecc';

                fetch(`https://api.geoapify.com/v1/geocode/autocomplete?text=${encodeURIComponent(query)}&country=us&limit=8&apiKey=${GEOAPIFY_API_KEY}`)
                    .then(res => res.json())
                    .then(data => {
                        if (!data.features || data.features.length === 0) {
                            response([]);
                            return;
                        }
                        const results = data.features.map(item => {
                            const props = item.properties;
                            const displayName = props.name || props.address_line1 || '';
                            const state = props.state ? ', ' + props.state : '';
                            return {
                                label: displayName + state + ', ' + props.country,
                                value: displayName,
                                lat: parseFloat(props.lat),
                                lng: parseFloat(props.lon),
                                fullName: props.formatted
                            };
                        });
                        response(results);

                    })
                    .catch(err => {
                        console.warn('Nominatim CORS blocked, trying alternative...');
                        // Fallback: Use browser Geolocation API if autocomplete fails
                        // User can manually select location for now
                        response([]);
                    });
            },
            select: function (event, ui) {
                selectedLat = ui.item.lat;
                selectedLng = ui.item.lng;
                selectedLocation = ui.item.value;
                document.getElementById('locationInput').value = ui.item.label;
                return false;
            },
            minLength: 1,
            delay: 10
        });

        // Form validation and submission
        document.getElementById('parkingSearchForm').addEventListener('submit', function (e) {
            e.preventDefault();

            const locationInput = document.getElementById('locationInput').value.trim();
            const checkInDate = document.getElementById('checkInDate').value;
            const checkInTime = document.getElementById('checkInTime').value;
            const checkOutDate = document.getElementById('checkOutDate').value;
            const checkOutTime = document.getElementById('checkOutTime').value;

            // Clear previous errors
            document.getElementById('locationError').style.display = 'none';

            // Validate location selection
            if (!selectedLat || !selectedLng) {
                document.getElementById('locationError').textContent = 'Please select a location from the dropdown';
                document.getElementById('locationError').style.display = 'block';
                return;
            }

            // Validate dates
            const checkIn = new Date(checkInDate + ' ' + checkInTime);
            const checkOut = new Date(checkOutDate + ' ' + checkOutTime);

            if (checkOut <= checkIn) {
                document.getElementById('locationError').textContent = 'Check-out time must be after check-in time';
                document.getElementById('locationError').style.display = 'block';
                return;
            }

            // Show loading state
            document.getElementById('searchBtn').disabled = true;
            document.getElementById('loadingSpinner').style.display = 'block';
            document.getElementById('successMsg').style.display = 'block';

            // Redirect to results page after brief delay
            setTimeout(() => {
                const searchUrl = `results.php?location=${encodeURIComponent(selectedLocation)}&lat=${selectedLat}&lng=${selectedLng}&checkIn=${checkInDate}T${checkInTime}&checkOut=${checkOutDate}T${checkOutTime}`;
                window.location.href = searchUrl;
            }, 1000);
        });

        // Validate checkout date is after checkin date
        document.getElementById('checkInDate').addEventListener('change', function () {
            const checkInDate = this.value;
            document.getElementById('checkOutDate').min = checkInDate;

            // If checkout is before checkin, set it to same day
            const checkOutDate = document.getElementById('checkOutDate').value;
            if (checkOutDate < checkInDate) {
                document.getElementById('checkOutDate').value = checkInDate;
            }
        });