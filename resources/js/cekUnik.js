import { ref, watch } from 'vue';
import axios from 'axios';
 
// Validasi keunikan ke server: debounce 400 ms dan batalkan request lama.
export function useCekUnik(sumber, namaRute, namaParam, { minimal = 1, abaikan = null } = {}) {
    const status = ref(''); // '' | 'ok' | 'dipakai'
    let timer = null;
    let controller = null;
 
    watch(sumber, (nilai) => {
        clearTimeout(timer);
        if (controller) controller.abort();
        status.value = '';
 
        if (!nilai || String(nilai).length < minimal) return;
 
        timer = setTimeout(async () => {
            controller = new AbortController();
            try {
                const { data } = await axios.get(route(namaRute), {
                    params: { [namaParam]: nilai, abaikan },
                    signal: controller.signal,
                });
                status.value = data.tersedia ? 'ok' : 'dipakai';
            } catch (e) {
                if (!axios.isCancel(e)) status.value = '';
            }
        }, 400);
    });
 
    return status;
}
