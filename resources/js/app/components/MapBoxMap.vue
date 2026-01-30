<script setup>
import { onMounted, reactive, ref, watch } from "vue";
import mapboxgl from "mapbox-gl";
import "mapbox-gl/dist/mapbox-gl.css";
import { router } from '@inertiajs/vue3'

const props = defineProps([
  'center',
  'markersData',
  'heatmap',
  'filterPlacesCandidateActive'
]);

mapboxgl.accessToken = "pk.eyJ1IjoiY2hyaWRkeXAiLCJhIjoiY2lxMnVvdm5iMDA4dnhsbTQ5aHJzcGs0MyJ9.X9o_rzNLNesDxdra4neC_A";
const mapContainer = ref(null);
const map = ref(null);
const resizeTimeout = ref(null);
const observer = ref(null);
const markerInstances = ref([]);
const markersData = ref([]);

onMounted(() => {
  map.value = new mapboxgl.Map({
    container: mapContainer.value,
    style: props.heatmap ? "mapbox://styles/mapbox/dark-v11" : "mapbox://styles/mapbox/outdoors-v12",
    center: props.center ? [props.center.lng,props.center.lat] : [-74.2973, 4.5709],
    zoom: props.center ? props.center.zoom : 4
  });
  if(props.heatmap){
    addHeatmap()
  }
  addControls();
  resizeMap();
  updateMarkers(props.markersData);
});

const addHeatmap = () => {
  map.value.on('load',() => {
    
    map.value.addSource('earthquakes', {
      'type': 'geojson',
      'data': props.heatmap
    });

    map.value.addLayer(
      {
        'id': 'earthquakes-heat',
        'type': 'heatmap',
        'source': 'earthquakes',
        'maxzoom': 9,
        'paint': {
            'heatmap-weight': [
                'interpolate',
                ['linear'],
                ['get', 'mag'],
                0,
                0,
                6,
                1
            ],
            'heatmap-intensity': [
                'interpolate',
                ['linear'],
                ['zoom'],
                0,
                1,
                9,
                3
            ],
            'heatmap-color': [
                'interpolate',
                ['linear'],
                ['heatmap-density'],
                0,
                'rgba(33,102,172,0)',
                0.2,
                'rgb(103,169,207)',
                0.4,
                'rgb(209,229,240)',
                0.6,
                'rgb(253,219,199)',
                0.8,
                'rgb(239,138,98)',
                1,
                'rgb(178,24,43)'
            ],
            'heatmap-radius': [
                'interpolate',
                ['linear'],
                ['zoom'],
                0,
                2,
                9,
                20
            ],
            'heatmap-opacity': [
                'interpolate',
                ['linear'],
                ['zoom'],
                7,
                1,
                9,
                0
            ]
        }
      },
      'waterway-label'
      );

        map.value.addLayer(
            {
                'id': 'earthquakes-point',
                'type': 'circle',
                'source': 'earthquakes',
                'minzoom': 7,
                'paint': {
                    'circle-radius': [
                        'interpolate',
                        ['linear'],
                        ['zoom'],
                        7,
                        ['interpolate', ['linear'], ['get', 'mag'], 1, 1, 6, 4],
                        16,
                        ['interpolate', ['linear'], ['get', 'mag'], 1, 5, 6, 50]
                    ],
                    'circle-color': [
                        'interpolate',
                        ['linear'],
                        ['get', 'mag'],
                        1,
                        'rgba(33,102,172,0)',
                        2,
                        'rgb(103,169,207)',
                        3,
                        'rgb(209,229,240)',
                        4,
                        'rgb(253,219,199)',
                        5,
                        'rgb(239,138,98)',
                        6,
                        'rgb(178,24,43)'
                    ],
                    'circle-stroke-color': 'white',
                    'circle-stroke-width': 1,
                    'circle-opacity': [
                        'interpolate',
                        ['linear'],
                        ['zoom'],
                        7,
                        0,
                        8,
                        1
                    ]
                }
            },
            'waterway-label'
        );

  })
}

const addControls = () => {
  map.value.addControl(new mapboxgl.NavigationControl(), "top-left");
  map.value.addControl(new mapboxgl.FullscreenControl(), "top-left");
}

const resizeMap = () => {
  observer.value = new ResizeObserver(() => {
    clearTimeout(resizeTimeout.value);
    resizeTimeout.value = setTimeout(() => {
      if (map.value) {
        map.value.resize();
      }
    },150);
  });

  observer.value.observe(mapContainer.value);
}

const updateMarkers = (newMarkersData) => {
  removeMarkers();
  addMarkers(newMarkersData);
}

const removeMarkers = () => {
  markerInstances.value.forEach(markerInstance => {
    markerInstance.remove();
  });
}

const addMarkers = (newMarkersData) => {
  markersData.value = newMarkersData;
  if(!markersData.value) return;
  markersData.value.forEach(markerItem => {
    if(props.filterPlacesCandidateActive){
      var element = document.createElement('div');
      element.className = 'custom-marker';
      element.textContent = new Intl.NumberFormat('es-CO').format(markerItem.text2); // aquí puedes poner cualquier número
      // Estilos directamente en línea o puedes usar clases CSS
      element.style.width = '30px';
      element.style.height = '30px';
      element.style.fontSize = '10px';
      element.style.backgroundColor = 'white';
      element.style.borderRadius = '50%';
      element.style.display = 'flex';
      element.style.justifyContent = 'center';
      element.style.alignItems = 'center';
      element.style.color = '#000';
      element.style.border = '1px solid #444';
      element.style.boxShadow = '0 0 4px rgba(0,0,0,0.3)';
      element.style.cursor = 'pointer';
      var markerDynamic = element;
    }else{
      var markerDynamic = {scale:0.8};
    }
    const marker = new mapboxgl.Marker(markerDynamic)
    .setLngLat([markerItem.lng, markerItem.lat])
    .addTo(map.value);

    let contentPopup = "";
    if(markerItem.text1){
      contentPopup += "<div class='text-black'><b>Puesto: </b> "+markerItem.text1+"</div>";
    }
    if(markerItem.text2){
      contentPopup += "<div class='text-black'><b>Votos: </b> "+new Intl.NumberFormat('es-CO').format(markerItem.text2)+"</div>";
    }

    const popup = new mapboxgl.Popup({
      closeButton: false,
      closeOnClick: false,
      offset: 20
    }).setHTML(contentPopup);

    marker.getElement().addEventListener("mouseenter", () => {
      popup.setLngLat([markerItem.lng,markerItem.lat]).addTo(map.value);
    });

    marker.getElement().addEventListener("mouseleave", () => {
      popup.remove();
    });

    marker.getElement().addEventListener("click", () => {
      viewPlaceDetailEvent(markerItem);
    });

    if(markerItem.url){
      marker.getElement().addEventListener("click", () => {
        goToUrl(markerItem.url)
      });
    }

    markerInstances.value.push(marker);
  });
}

const goToUrl = (url) => {
  router.get(url);
}

watch(() => props.markersData, (newMarkersData) => {
  updateMarkers(newMarkersData);
});

const emit = defineEmits(['viewPlaceDetail'])

const viewPlaceDetailEvent = (markerItem) => {
  emit('viewPlaceDetail',markerItem)
}
</script>

<template>
  <div ref="mapContainer" class="map-container"></div>
</template>

<style scoped>
.map-container {
  width: 100%;
  height: 100%;
}
</style>