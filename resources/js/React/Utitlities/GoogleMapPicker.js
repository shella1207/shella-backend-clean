import React, { useState, useCallback, useEffect,useRef } from 'react';
import { Autocomplete, GoogleMap, Marker, useJsApiLoader } from '@react-google-maps/api';

const containerStyle = {
  width: '100%',
  height: '400px',
};

const defaultCenter = {
  lat: 24.7136,
  lng: 46.6753,
};

function GoogleMapPicker({ location, setLocation, setAdress , className = '', hasSearch = true }) {

    const autocompleteRef = useRef(null);
    const [selectedLocation, setSelectedLocation] = useState(location || defaultCenter);
    const [address, setAddress] = useState("");

    if (!window.GOOGLE_MAPS_API_KEY) {
      console.error('Google Maps API key is missing');
      return <div>Error: Google Maps API key is missing</div>;
    }

    const { isLoaded, loadError } = useJsApiLoader({
      googleMapsApiKey: window.GOOGLE_MAPS_API_KEY,
      libraries: ['places'],
    });


    const onLoad = (autocomplete) => {
      autocompleteRef.current = autocomplete;
    };

    const onPlaceChanged = () => {
        if (autocompleteRef.current !== null) {
          const place = autocompleteRef.current.getPlace();
          if (place.geometry) {
            const { location } = place.geometry;
            setSelectedLocation({
              lat: location.lat(),
              lng: location.lng(),
            });
          } else {
            alert("لا توجد إحداثيات متاحة لهذا العنوان");
          }
        }
    };

    const getAddressFromCoordinates = (position) => {
        if (!map || !position) return;

        const geocoder = new window.google.maps.Geocoder();
        geocoder.geocode({ location: position }, (results, status) => {
          if (status === "OK" && results[0]) {
            setAddress(results[0].formatted_address);
          } else {
            setAddress("غير معرف");
            console.error("Geocoder error:", status);
          }
        });
    };

  const handleMapClick = useCallback((e) => {
    if (e.latLng) {
      const newLocation = {
        lat: e.latLng.lat(),
        lng: e.latLng.lng(),
      };
      setSelectedLocation(newLocation);
      getAddressFromCoordinates(newLocation);
    }
  }, [setLocation]);

  useEffect(()=>{
    if(setLocation)setLocation(selectedLocation);
  },[selectedLocation])
  useEffect(()=>{
    if(setAddress)setAddress(address);
  },[address])

  if (loadError) {
    return <div>Error loading maps</div>;
  }

  if (!isLoaded) {
    return <div>Loading map...</div>;
  }

  return (


<>
            {hasSearch?(

                <Autocomplete
                    onLoad={onLoad}
                    onPlaceChanged={onPlaceChanged}
                    style={{  }}
                    fields={["geometry", "formatted_address"]}
                    >

                        <input
                            type="text"
                            name="homeLocation"
                            style={{ outline:'none' }}
                            placeholder="saudi arabia gcc656 mmt 11m"
                            className="border-0 p-0 input-field"
                        />

                </Autocomplete>

            ):(null)}

            <div className={className}>
      <GoogleMap
        mapContainerStyle={containerStyle}
        center={selectedLocation}
        zoom={16}
        onClick={handleMapClick}
      >
        {selectedLocation && <Marker position={selectedLocation} />}
      </GoogleMap>

    </div>
    </>
  );
}

export default GoogleMapPicker;
