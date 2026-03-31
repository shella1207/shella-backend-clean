@extends('layouts.admin.app')

@section('title', translate('Zone 2 Map View'))

@push('css_or_js')
<style>
    #map-canvas {
        height: 600px;
        width: 100%;
        border-radius: 8px;
    }
    .map-warper {
        position: relative;
        margin-top: 20px;
    }
    .info-window-content {
        padding: 10px;
    }
    .info-window-content h4 {
        margin: 0 0 5px 0;
        font-size: 16px;
        font-weight: bold;
    }
    .info-window-content p {
        margin: 5px 0;
        font-size: 14px;
        color: #666;
    }
</style>
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title">
                <span class="page-header-icon">
                    <img src="{{asset('public/assets/admin/img/zone.png')}}" class="w--26" alt="">
                </span>
                <span>
                    {{ translate('Zone 2 Map View') }} - {{ translate('Active Zone & Restaurants') }}
                </span>
            </h1>
        </div>
        <!-- End Page Header -->
        
        <div class="row g-3">
            <div class="col-12">
                <div class="card shadow--card">
                    <div class="card-header">
                        <h5 class="card-title">
                            {{ translate('Zone 2 Coverage Area') }}
                        </h5>
                        <div class="mt-2">
                            <span class="badge badge-success" style="background-color: #00FF00; color: #000; padding: 8px 12px; font-size: 14px;">
                                <strong>{{ $restaurantsInsideCount }}</strong> {{ translate('Restaurants Inside Zone 2') }}
                            </span>
                            <span class="badge badge-secondary ml-2" style="padding: 8px 12px; font-size: 14px;">
                                {{ translate('Total') }}: <strong>{{ $totalRestaurantsCount }}</strong> {{ translate('Restaurants') }}
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="map-warper rounded">
                            <div id="map-canvas"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('script_2')
<script src="https://maps.googleapis.com/maps/api/js?v=3.45.8&key={{\App\Models\BusinessSetting::where('key', 'map_api_key')->first()->value}}&libraries=places"></script>
<script>
    "use strict";
    
    let map;
    let zonePolygon;
    let restaurantMarkers = [];
    let infoWindow;
    let bounds = new google.maps.LatLngBounds();

    // aziz here - initialize the map with zone 2 polygon and all restaurant markers
    function initialize() {
        // Zone center coordinates
        const zoneCenter = { lat: {{ $zoneCenter->lat }}, lng: {{ $zoneCenter->lng }} };
        
        // Map options
        const mapOptions = {
            zoom: 12,
            center: zoneCenter,
            mapTypeId: google.maps.MapTypeId.ROADMAP
        };
        
        // Create map instance
        map = new google.maps.Map(document.getElementById("map-canvas"), mapOptions);
        
        // Create info window for restaurant markers
        infoWindow = new google.maps.InfoWindow();
        
        // Zone polygon coordinates - green polygon for zone 2
        const polygonCoords = [
            @foreach($zoneCoordinates as $coord)
            { lat: {{ $coord->lat }}, lng: {{ $coord->lng }} },
            @endforeach
        ];
        
        // Create and display zone polygon (green color)
        zonePolygon = new google.maps.Polygon({
            paths: polygonCoords,
            strokeColor: "#00FF00", // Green border
            strokeOpacity: 0.8,
            strokeWeight: 3,
            fillColor: "#00FF00", // Green fill
            fillOpacity: 0.2, // Semi-transparent
        });
        
        zonePolygon.setMap(map);
        
        // Extend bounds to include polygon
        zonePolygon.getPaths().forEach(function(path) {
            path.forEach(function(latlng) {
                bounds.extend(latlng);
            });
        });
        
        // Add restaurant markers - aziz: different colors for inside vs outside zone
        const restaurants = @json($stores);
        
        restaurants.forEach(function(restaurant) {
            if (restaurant.lat && restaurant.lng) {
                const position = { lat: restaurant.lat, lng: restaurant.lng };
                
                // aziz: green marker for restaurants inside zone, red for outside
                const markerColor = restaurant.inside_zone ? 'green' : 'red';
                const markerIcon = restaurant.inside_zone 
                    ? 'http://maps.google.com/mapfiles/ms/icons/green-dot.png'
                    : 'http://maps.google.com/mapfiles/ms/icons/red-dot.png';
                
                // Create marker for each restaurant
                const marker = new google.maps.Marker({
                    position: position,
                    map: map,
                    title: restaurant.name + (restaurant.inside_zone ? ' (Inside Zone 2)' : ' (Outside Zone 2)'),
                    icon: {
                        url: markerIcon,
                        scaledSize: new google.maps.Size(32, 32)
                    }
                });
                
                // Create info window content
                const zoneStatus = restaurant.inside_zone 
                    ? '<span style="color: green; font-weight: bold;">✓ Inside Zone 2</span>' 
                    : '<span style="color: red; font-weight: bold;">✗ Outside Zone 2</span>';
                
                const infoContent = `
                    <div class="info-window-content">
                        <h4>${restaurant.name}</h4>
                        <p><strong>ID:</strong> ${restaurant.id}</p>
                        ${restaurant.address ? `<p><strong>Address:</strong> ${restaurant.address}</p>` : ''}
                        <p><strong>Status:</strong> ${restaurant.status == 1 ? 'Active' : 'Inactive'}</p>
                        <p><strong>Zone ID:</strong> ${restaurant.zone_id || 'N/A'}</p>
                        <p><strong>Location:</strong> ${zoneStatus}</p>
                        <p><strong>Coordinates:</strong> ${restaurant.lat.toFixed(6)}, ${restaurant.lng.toFixed(6)}</p>
                    </div>
                `;
                
                // Add click listener to marker
                marker.addListener('click', function() {
                    infoWindow.setContent(infoContent);
                    infoWindow.open(map, marker);
                });
                
                restaurantMarkers.push(marker);
                bounds.extend(position);
            }
        });
        
        // Fit map to show all markers and polygon
        if (restaurantMarkers.length > 0 || polygonCoords.length > 0) {
            map.fitBounds(bounds);
            // Adjust zoom level if too zoomed out
            google.maps.event.addListenerOnce(map, 'bounds_changed', function() {
                if (map.getZoom() > 15) {
                    map.setZoom(15);
                }
            });
        } else {
            // If no markers, center on zone
            map.setCenter(zoneCenter);
            map.setZoom(12);
        }
    }
    
    // Initialize map when page loads
    google.maps.event.addDomListener(window, 'load', initialize);
</script>
@endpush

