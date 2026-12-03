import { ref } from 'vue'

const isOpen = ref(false)
const initialContext = ref(null)
const openCount = ref(0)

let eventListenerBound = false

function normalizeContext(context) {
    if (!context || typeof context !== 'object') {
        return { tab: 'quote' }
    }
    return {
        ...context,
        tab: context.tab === 'consultation' ? 'consultation' : 'quote',
    }
}

export function openQuoteModal(context = null) {
    initialContext.value = normalizeContext(context)
    openCount.value += 1
    isOpen.value = true
}

export function closeQuoteModal() {
    isOpen.value = false
}

export function toggleQuoteModal(context = null) {
    if (isOpen.value) {
        closeQuoteModal()
    } else {
        openQuoteModal(context)
    }
}

function bindGlobalEventListener() {
    if (eventListenerBound || typeof window === 'undefined') return
    eventListenerBound = true
    window.addEventListener('open-quote-modal', (event) => {
        openQuoteModal(event?.detail ?? null)
    })
}

export function useQuoteModal() {
    bindGlobalEventListener()
    return {
        isOpen,
        initialContext,
        openCount,
        openQuoteModal,
        closeQuoteModal,
        toggleQuoteModal,
    }
}

export default useQuoteModal
