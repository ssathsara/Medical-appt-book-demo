import { ref } from 'vue';
import { api } from '../utils/api';

/**
 * Loads the option lists used by the clinic search filters
 * (clinic types, services, locations) shared by the Home and Search pages.
 */
export function useClinicFilters() {
    const clinicTypes = ref([]);
    const services = ref({}); // { id: name }
    const locations = ref({}); // { id: name }

    async function loadFilters() {
        const [types, servicesMap, locationsMap] = await Promise.all([
            api.get('/clinic-types'),
            api.get('/services'),
            api.get('/locations'),
        ]);
        clinicTypes.value = types;
        services.value = servicesMap;
        locations.value = locationsMap;
    }

    return { clinicTypes, services, locations, loadFilters };
}
