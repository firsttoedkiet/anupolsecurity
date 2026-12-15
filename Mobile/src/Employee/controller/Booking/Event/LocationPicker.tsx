import React, { useState, useEffect, useRef, useContext } from "react";
import {
  Dialog,
  DialogTitle,
  DialogContent,
  TextField,
  Button,
  Box,
  IconButton,
  List,
  ListItem,
  ListItemText,
  CircularProgress,
  Typography,
  useMediaQuery,
  useTheme,
} from "@mui/material";
import { HttpContext } from "@/context/Context";
import * as Icon from "@mui/icons-material";

const GOOGLE_MAPS_API_KEY = import.meta.env.VITE_GOOGLE_MAPS_API_KEY || "";


interface LocationPickerProps {
  open: boolean;
  onClose: () => void;
  onSelect: (location: { name: string; lat: number; lng: number }) => void;
  value?: string;
  location?: { name: string; lat: number; lng: number } | null; // Optional location data with coordinates
  label: string;
}

const LocationPicker: React.FC<LocationPickerProps> = ({
  open,
  onClose,
  onSelect,
  value,
  location,
  label,
}) => {
  const theme = useTheme();
  const isMobile = useMediaQuery(theme.breakpoints.down("sm"));
  const { Get } = useContext(HttpContext);
  const [searchQuery, setSearchQuery] = useState("");
  const [searchResults, setSearchResults] = useState<
    Array<{ name: string; lat: number; lng: number }>
  >([]);
  const [isSearching, setIsSearching] = useState(false);
  const [selectedLocation, setSelectedLocation] = useState<{
    name: string;
    lat: number;
    lng: number;
  } | null>(null);
  const [mapCenter, setMapCenter] = useState<{ lat: number; lng: number }>({
    lat: 13.7563,
    lng: 100.5018,
  }); // Bangkok default
  const [mapZoom, setMapZoom] = useState(13);
  const isSelectingRef = useRef(false);
  
  // Google Maps refs
  const mapRef = useRef<HTMLDivElement>(null);
  const searchInputRef = useRef<HTMLInputElement>(null);
  const mapInstanceRef = useRef<any>(null);
  const markerRef = useRef<any>(null);
  const autocompleteRef = useRef<any>(null);
  const geocoderRef = useRef<any>(null);
  const [isGoogleMapsLoaded, setIsGoogleMapsLoaded] = useState(false);

  // Load Google Maps API
  useEffect(() => {
    if (!GOOGLE_MAPS_API_KEY) {
      return;
    }

    if (window.google?.maps?.Map) {
      setIsGoogleMapsLoaded(true);
      return;
    }

    const existingScript = document.querySelector(
      `script[src*="maps.googleapis.com"]`
    );
    if (existingScript) {
      const checkLoaded = setInterval(() => {
        if (window.google?.maps?.Map) {
          clearInterval(checkLoaded);
          setIsGoogleMapsLoaded(true);
        }
      }, 100);
      
      setTimeout(() => {
        clearInterval(checkLoaded);
      }, 10000);
      
      return () => clearInterval(checkLoaded);
    }

    const callbackName = `initGoogleMap_${Date.now()}`;
    (window as any)[callbackName] = () => {
      setTimeout(() => {
        if (window.google?.maps?.Map) {
          setIsGoogleMapsLoaded(true);
          delete (window as any)[callbackName];
        }
      }, 100);
    };

    // Load Google Maps script with callback
    const script = document.createElement("script");
    script.src = `https://maps.googleapis.com/maps/api/js?key=${GOOGLE_MAPS_API_KEY}&libraries=places&callback=${callbackName}&loading=async`;
    script.async = true;
    script.defer = true;
    script.onerror = () => {
      delete (window as any)[callbackName];
    };
    document.head.appendChild(script);

    return () => {
      // Don't remove script as it might be used by other components
    };
  }, []);

  // Helper function to initialize map instance
  const initializeMapInstance = React.useCallback(() => {
    if (!mapRef.current || !window.google?.maps?.Map || mapInstanceRef.current) {
      return;
    }

    try {
      mapInstanceRef.current = new window.google.maps.Map(mapRef.current, {
        center: mapCenter,
        zoom: mapZoom,
        mapTypeControl: false,
        streetViewControl: false,
        fullscreenControl: false,
      });

      geocoderRef.current = new window.google.maps.Geocoder();
    } catch (error) {
      // Silent error handling
    }
  }, [mapCenter, mapZoom]);

  // Initialize Google Map
  useEffect(() => {
    if (!open || !isGoogleMapsLoaded) return;

    if (!mapRef.current) {
      const retryTimer = setTimeout(() => {
        if (mapRef.current && !mapInstanceRef.current && window.google?.maps?.Map) {
          initializeMapInstance();
          if (mapInstanceRef.current) {
            mapInstanceRef.current.addListener("click", (e: any) => {
              if (e.latLng) {
                handleMapClick(e.latLng.lat(), e.latLng.lng());
              }
            });
          }
        }
      }, 200);
      return () => clearTimeout(retryTimer);
    }
    
    if (!window.google?.maps?.Map) {
      return;
    }

    if (!mapInstanceRef.current) {
      initializeMapInstance();
      if (mapInstanceRef.current) {
        mapInstanceRef.current.addListener("click", (e: any) => {
          if (e.latLng) {
            handleMapClick(e.latLng.lat(), e.latLng.lng());
          }
        });
      }
    } else {
      // Map instance exists, but may need to be recreated if element changed
      try {
        if (mapRef.current) {
          const mapDiv = mapRef.current;
          const hasMapContent = mapDiv.querySelector('.gm-style') !== null || mapDiv.querySelector('div[style*="position"]') !== null;
          
          if (!hasMapContent || mapDiv.children.length === 0) {
            if (mapInstanceRef.current && window.google?.maps?.event) {
              try {
                window.google.maps.event.clearInstanceListeners(mapInstanceRef.current);
              } catch (e) {
                // Ignore errors
              }
            }
            mapInstanceRef.current = null;
            markerRef.current = null;
            mapDiv.innerHTML = '';
            initializeMapInstance();
            if (mapInstanceRef.current) {
              mapInstanceRef.current.addListener("click", (e: any) => {
                if (e.latLng) {
                  handleMapClick(e.latLng.lat(), e.latLng.lng());
                }
              });
            }
            return;
          }
        }
        
        setTimeout(() => {
          if (mapInstanceRef.current && window.google?.maps?.event) {
            window.google.maps.event.trigger(mapInstanceRef.current, "resize");
          }
        }, 100);
        
        // Update map center and zoom
        mapInstanceRef.current.setCenter(mapCenter);
        mapInstanceRef.current.setZoom(mapZoom);
        
        if (mapRef.current) {
          const rect = mapRef.current.getBoundingClientRect();
          
          if (rect.width === 0 || rect.height === 0) {
            setTimeout(() => {
              if (mapInstanceRef.current && window.google?.maps?.event) {
                window.google.maps.event.trigger(mapInstanceRef.current, "resize");
              }
            }, 500);
          }
        }
      } catch (error) {
        if (mapInstanceRef.current && window.google?.maps?.event) {
          try {
            window.google.maps.event.clearInstanceListeners(mapInstanceRef.current);
          } catch (e) {
            // Ignore errors
          }
        }
        mapInstanceRef.current = null;
        markerRef.current = null;
        if (mapRef.current) {
          mapRef.current.innerHTML = '';
        }
        initializeMapInstance();
        if (mapInstanceRef.current) {
          mapInstanceRef.current.addListener("click", (e: any) => {
            if (e.latLng) {
              handleMapClick(e.latLng.lat(), e.latLng.lng());
            }
          });
        }
      }
    }
  }, [open, isGoogleMapsLoaded, mapCenter, mapZoom, initializeMapInstance]);

  // Helper function to initialize autocomplete
  const initializeAutocomplete = React.useCallback((searchInput: HTMLInputElement) => {
    try {
      if (autocompleteRef.current) {
        return;
      }

      autocompleteRef.current = new window.google.maps.places.Autocomplete(searchInput, {
        componentRestrictions: { country: ["th"] },
        fields: ["formatted_address", "geometry", "name", "place_id", "address_components"],
        types: ["establishment", "geocode"],
      });

      autocompleteRef.current.addListener("place_changed", () => {
        const place = autocompleteRef.current?.getPlace();
        if (place?.geometry?.location) {
          const lat = place.geometry.location.lat();
          const lng = place.geometry.location.lng();
          
          const companyName = place.name || "";
          const address = place.formatted_address || "";
          
          // ถ้ามีชื่อบริษัท ให้แสดง "ชื่อบริษัท, ที่อยู่" ถ้าไม่มีชื่อบริษัท ให้แสดงแค่ที่อยู่
          const displayName = companyName 
            ? `${companyName}${address ? `, ${address}` : ""}`
            : address;
          
          const location = { 
            name: displayName, 
            lat, 
            lng 
          };
          
          setSelectedLocation(location);
          setMapCenter({ lat, lng });
          setMapZoom(15);
          setSearchQuery(companyName || address);
          setSearchResults([]);
        }
      });
    } catch (error) {
      // Silent error handling
    }
  }, []);

  useEffect(() => {
    if (!open) {
      if (autocompleteRef.current && window.google?.maps?.event) {
        try {
          window.google.maps.event.clearInstanceListeners(autocompleteRef.current);
        } catch (error) {
          // Silent error handling
        }
        autocompleteRef.current = null;
      }
      return;
    }
    
    if (autocompleteRef.current) {
      return;
    }

    if (!isGoogleMapsLoaded) {
      return;
    }
    
    if (!window.google?.maps?.places?.Autocomplete) {
      return;
    }

    let retryCount = 0;
    const maxRetries = 10;
    let retryTimer: NodeJS.Timeout | null = null;
    
    const tryInitialize = () => {
      if (autocompleteRef.current) {
        return;
      }

      const searchInput = searchInputRef.current || (document.getElementById("location-search-input") as HTMLInputElement);
      if (!searchInput) {
        retryCount++;
        if (retryCount < maxRetries) {
          retryTimer = setTimeout(tryInitialize, 100);
        }
        return;
      }

      initializeAutocomplete(searchInput);
    };

    const timer = setTimeout(tryInitialize, 200);

    return () => {
      clearTimeout(timer);
      if (retryTimer) {
        clearTimeout(retryTimer);
      }
      if (autocompleteRef.current && window.google?.maps?.event) {
        try {
          window.google.maps.event.clearInstanceListeners(autocompleteRef.current);
        } catch (error) {
          // Silent error handling
        }
        autocompleteRef.current = null;
      }
    };
  }, [open, isGoogleMapsLoaded, initializeAutocomplete]);

  useEffect(() => {
    if (!mapInstanceRef.current || !selectedLocation || !isGoogleMapsLoaded) return;
    
    if (!window.google?.maps?.Marker) {
      return;
    }

    try {
      if (!markerRef.current) {
        markerRef.current = new window.google.maps.Marker({
          position: { lat: selectedLocation.lat, lng: selectedLocation.lng },
          map: mapInstanceRef.current,
          draggable: true,
          animation: window.google.maps.Animation?.DROP || 1,
        });

        markerRef.current.addListener("dragend", (e: any) => {
          if (e.latLng) {
            handleMapClick(e.latLng.lat(), e.latLng.lng());
          }
        });
        
        mapInstanceRef.current.setCenter({ lat: selectedLocation.lat, lng: selectedLocation.lng });
        mapInstanceRef.current.setZoom(15);
      } else {
        markerRef.current.setPosition({
          lat: selectedLocation.lat,
          lng: selectedLocation.lng,
        });
        
        mapInstanceRef.current.setCenter({ lat: selectedLocation.lat, lng: selectedLocation.lng });
        mapInstanceRef.current.setZoom(15);
      }
    } catch (error) {
      // Silent error handling
    }
  }, [selectedLocation, isGoogleMapsLoaded]);

  useEffect(() => {
    if (open) {
      if (value) {
        setSearchQuery(value);
      }
      
      if (location) {
        setSelectedLocation(location);
        setMapCenter({ lat: location.lat, lng: location.lng });
        setMapZoom(15);
        
        setTimeout(() => {
          if (mapInstanceRef.current) {
            mapInstanceRef.current.setCenter({ lat: location.lat, lng: location.lng });
            mapInstanceRef.current.setZoom(15);
          }
        }, 300);
      } else if (value) {
        setSelectedLocation(null);
      } else {
        setSelectedLocation(null);
        setSearchQuery("");
      }
    }
  }, [value, location, open]);

  // Get user's current location on open
  useEffect(() => {
    if (open && navigator.geolocation) {
      navigator.geolocation.getCurrentPosition(
        (position) => {
          setMapCenter({
            lat: position.coords.latitude,
            lng: position.coords.longitude,
          });
        },
        () => {
          // Use default if geolocation fails
        }
      );
    }
  }, [open]);

  // Search location using backend API (fallback if Google Maps not available)
  const searchLocation = async (query: string) => {
    if (!query.trim()) {
      setSearchResults([]);
      return;
    }

    setIsSearching(true);
    try {
      await new Promise((resolve) => setTimeout(resolve, 300));
      
      const response = await Get(
        `geocoding/search?q=${encodeURIComponent(query)}&limit=5&countrycodes=th`
      );
      
      if (response?.data) {
        const results = response.data.map(
          (item: { display_name: string; lat: string; lon: string }) => ({
          name: item.display_name,
          lat: parseFloat(item.lat),
          lng: parseFloat(item.lon),
          })
        );
        setSearchResults(results);
      } else {
        setSearchResults([]);
      }
    } catch (error) {
      setSearchResults([]);
    } finally {
      setIsSearching(false);
    }
  };

  // Debounce search (only for backend API fallback when autocomplete is not available)
  useEffect(() => {
    if (isGoogleMapsLoaded && autocompleteRef.current) {
      return;
    }

    if (isSelectingRef.current) {
      return;
    }
    
    if (!searchQuery.trim()) {
      setSearchResults([]);
      return;
    }
    
    // Fallback: ใช้ backend API เมื่อ autocomplete ไม่พร้อมใช้งาน
    const timer = setTimeout(() => {
      searchLocation(searchQuery);
    }, 500);

    return () => clearTimeout(timer);
  }, [searchQuery, isGoogleMapsLoaded]);

  const handleMapClick = React.useCallback((lat: number, lng: number) => {
    if (geocoderRef.current && mapInstanceRef.current && window.google) {
      geocoderRef.current.geocode(
        { location: { lat, lng } },
        (results, status) => {
          if (status === "OK" && results && results.length > 0) {
            const result = results[0];
            const locationName = result.formatted_address || `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
            const location = { name: locationName, lat, lng };
            setSelectedLocation(location);
            setSearchQuery(locationName);
          } else {
            // Fallback to backend API
    Get(`geocoding/reverse?lat=${lat}&lng=${lng}`)
      .then((response) => {
        if (response?.data?.display_name) {
          const locationName = response.data.display_name;
          const location = { name: locationName, lat, lng };
          setSelectedLocation(location);
          setSearchQuery(locationName);
        } else {
          throw new Error("No display name in response");
        }
      })
        .catch(() => {
          const location = {
            name: `${lat.toFixed(6)}, ${lng.toFixed(6)}`,
            lat,
            lng,
          };
          setSelectedLocation(location);
          setSearchQuery(location.name);
        });
          }
        }
      );
    } else {
      // Fallback to backend API
      Get(`geocoding/reverse?lat=${lat}&lng=${lng}`)
        .then((response) => {
          if (response?.data?.display_name) {
            const locationName = response.data.display_name;
            const location = { name: locationName, lat, lng };
            setSelectedLocation(location);
            setSearchQuery(locationName);
          } else {
            throw new Error("No display name in response");
          }
        })
        .catch(() => {
          const location = {
            name: `${lat.toFixed(6)}, ${lng.toFixed(6)}`,
            lat,
            lng,
          };
          setSelectedLocation(location);
          setSearchQuery(location.name);
        });
    }
  }, [Get]);

  const handleSelectResult = (result: { name: string; lat: number; lng: number }) => {
    isSelectingRef.current = true;
    
    setSelectedLocation(result);
    setMapCenter({ lat: result.lat, lng: result.lng });
    setMapZoom(15);
    setSearchResults([]);
    setSearchQuery(result.name);
    
    setTimeout(() => {
      isSelectingRef.current = false;
    }, 100);
  };

  const handleConfirm = () => {
    if (selectedLocation) {
      onSelect(selectedLocation);
      onClose();
    }
  };

  const handleClose = () => {
    setSearchQuery("");
    setSearchResults([]);
    setSelectedLocation(null);
    onClose();
  };

  return (
    <>
      {/* CSS สำหรับ Google Places Autocomplete dropdown */}
      <style>
        {`
          .pac-container {
            z-index: 1300 !important; /* สูงกว่า MUI Dialog (1300) */
            border-radius: 0.375rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            border: 1px solid #dee2e6;
            margin-top: 2px;
            font-family: inherit;
          }
          .pac-item {
            padding: 0.75rem 1rem;
            cursor: pointer;
            border-bottom: 1px solid #eee;
            font-size: 0.9rem;
          }
          .pac-item:last-child {
            border-bottom: none;
          }
          .pac-item:hover {
            background-color: #f8f9fa;
          }
          .pac-item-selected {
            background-color: #e7f5e7;
          }
          .pac-item-query {
            font-weight: 600;
            color: #333;
          }
          .pac-item-secondary {
            color: #6c757d;
          }
          .pac-icon {
            display: none;
          }
          .pac-matched {
            font-weight: 600;
          }
        `}
      </style>
    <Dialog
      open={open}
      onClose={handleClose}
      maxWidth="md"
      fullWidth
      fullScreen={false}
      TransitionProps={{
        onEntered: () => {
          setTimeout(() => {
            if (mapInstanceRef.current && window.google?.maps?.event) {
              window.google.maps.event.trigger(mapInstanceRef.current, "resize");
            }
          }, 100);
        },
      }}
      PaperProps={{
        sx: {
          height: isMobile ? "85vh" : "90vh",
          maxHeight: isMobile ? "85vh" : "90vh",
          m: isMobile ? 2 : 0,
        },
      }}
    >
      <DialogTitle>
        <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
          <Icon.LocationOn sx={{ color: "#2e7d32" }} />
          <Typography variant="h6">{label}</Typography>
        </Box>
      </DialogTitle>
      <DialogContent 
        sx={{ 
          p: 2, 
          display: "flex", 
          flexDirection: "column", 
          gap: 2,
          overflow: "auto",
          flex: 1,
        }}
      >
        <TextField
          id="location-search-input"
          inputRef={searchInputRef}
          fullWidth
          placeholder="ค้นหาสถานที่..."
          value={searchQuery}
          onChange={(e) => setSearchQuery(e.target.value)}
          onKeyDown={(e) => {
            // ถ้ากด Enter และ Google Places Autocomplete ไม่แสดงผล ให้ใช้ backend API
            if (e.key === "Enter" && searchQuery.trim() && searchResults.length === 0) {
              e.preventDefault();
              searchLocation(searchQuery);
            }
          }}
          InputProps={{
            startAdornment: <Icon.Search sx={{ mr: 1, color: "text.secondary" }} />,
            endAdornment: isSearching ? (
              <CircularProgress size={20} />
            ) : (
              searchQuery && (
                <IconButton
                  size="small"
                  onClick={() => {
                    setSearchQuery("");
                    setSearchResults([]);
                  }}
                >
                  <Icon.Clear />
                </IconButton>
              )
            ),
          }}
        />

        {isSearching && searchQuery && (
          <Box
            sx={{
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              py: 2,
            }}
          >
            <CircularProgress size={24} />
            <Typography variant="body2" sx={{ ml: 2, color: "text.secondary" }}>
              กำลังค้นหา...
            </Typography>
          </Box>
        )}

        {!isSearching && searchResults.length > 0 && (
          <Box
            sx={{
              maxHeight: isMobile ? 250 : 300,
              minHeight: isMobile ? 150 : 200,
              overflowY: "auto",
              border: "1px solid #e0e0e0",
              borderRadius: 1,
              bgcolor: "background.paper",
              zIndex: 1000,
              position: "relative",
            }}
          >
            <List>
              {searchResults.map((result, index) => (
                <ListItem
                  key={index}
                  button
                  onClick={() => handleSelectResult(result)}
                  sx={{
                    "&:hover": { bgcolor: "action.hover" },
                    py: 1.5,
                  }}
                >
                  <Icon.LocationOn sx={{ mr: 1.5, color: "#2e7d32", fontSize: 24 }} />
                  <ListItemText
                    primary={result.name}
                    primaryTypographyProps={{ 
                      variant: "body1",
                      sx: { fontSize: isMobile ? "0.875rem" : "0.95rem" },
                    }}
                  />
                </ListItem>
              ))}
            </List>
          </Box>
        )}

        {!isSearching &&
          searchQuery &&
          searchResults.length === 0 &&
          !selectedLocation &&
          !isGoogleMapsLoaded && (
          <Box
            sx={{
              p: 2,
              textAlign: "center",
              color: "text.secondary",
            }}
          >
            <Typography variant="body2">
              ไม่พบผลการค้นหา หรือเกิดข้อผิดพลาดในการเชื่อมต่อ
            </Typography>
            <Typography variant="caption" sx={{ mt: 1, display: "block" }}>
              กรุณาลองใหม่อีกครั้ง หรือคลิกที่แผนที่เพื่อเลือกตำแหน่ง
            </Typography>
          </Box>
        )}

        <Box
          ref={mapRef}
          sx={{
            flex: 1,
            minHeight: isMobile ? 300 : 400,
            borderRadius: 1,
            overflow: "hidden",
            border: "1px solid #e0e0e0",
            position: "relative",
            bgcolor: "#e0e0e0",
          }}
        >
          {!isGoogleMapsLoaded && (
            <Box
              sx={{
                position: "absolute",
                top: "50%",
                left: "50%",
                transform: "translate(-50%, -50%)",
                textAlign: "center",
              }}
            >
              <CircularProgress />
              <Typography variant="body2" sx={{ mt: 2 }}>
                กำลังโหลดแผนที่...
              </Typography>
            </Box>
          )}
        </Box>

        {selectedLocation && (
          <Box
            sx={{
              p: 2,
              bgcolor: "action.selected",
              borderRadius: 1,
              border: "1px solid",
              borderColor: "primary.main",
            }}
          >
            <Typography variant="body2" color="text.secondary">
              สถานที่ที่เลือก:
            </Typography>
            <Typography variant="body1" fontWeight="bold">
              {selectedLocation.name}
            </Typography>
            <Typography variant="caption" color="text.secondary">
              {selectedLocation.lat.toFixed(6)}, {selectedLocation.lng.toFixed(6)}
            </Typography>
          </Box>
        )}

        <Box sx={{ display: "flex", gap: 2, justifyContent: "flex-end" }}>
          <Button onClick={handleClose} variant="outlined">
            ยกเลิก
          </Button>
          <Button
            onClick={handleConfirm}
            variant="contained"
            disabled={!selectedLocation}
            startIcon={<Icon.Check />}
          >
            ยืนยัน
          </Button>
        </Box>
      </DialogContent>
    </Dialog>
    </>
  );
};

export default LocationPicker;
