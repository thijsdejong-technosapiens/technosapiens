/**
 * Web Speech API mic for SectionChatForm.
 * Owns recognition lifecycle; host keeps chat step / message field state.
 */
export default class ChatSpeech {

    /**
     * @param {object} form SectionChatForm instance
     */
    constructor(form) {
        this.form = form
    }

    /**
     * Web Speech mic — hidden when unsupported.
     */
    initMic() {
        const form = this.form
        const {$mic} = form.state
        const SpeechRecognitionApi = window.SpeechRecognition || window.webkitSpeechRecognition

        if (!($mic instanceof HTMLElement) || !SpeechRecognitionApi) {
            if ($mic instanceof HTMLElement) {
                $mic.setAttribute('hidden', '')
            }

            return
        }

        const recognition = new SpeechRecognitionApi()
        recognition.continuous = false
        recognition.interimResults = false
        recognition.lang = document.documentElement.lang || 'nl-NL'

        recognition.addEventListener('start', this.handleSpeechStart.bind(this))
        recognition.addEventListener('end', this.handleSpeechEnd.bind(this))
        recognition.addEventListener('error', this.handleSpeechError.bind(this))
        recognition.addEventListener('result', this.handleSpeechResult.bind(this))

        form.state.recognition = recognition
        this.syncMicVisibility()
        $mic.addEventListener('click', this.handleMicClick.bind(this))
    }

    syncMicVisibility() {
        const form = this.form
        const {$mic, chatStep} = form.state

        if (!($mic instanceof HTMLElement)) {
            return
        }

        if (chatStep !== form.STEP_MESSAGE) {
            $mic.setAttribute('hidden', '')
            return
        }

        if (form.state.recognition) {
            $mic.removeAttribute('hidden')
        }
    }

    /**
     * @param {Event} event
     */
    handleMicClick(event) {
        event.preventDefault()

        const form = this.form
        const {recognition, isListening} = form.state

        if (!recognition) {
            return
        }

        if (isListening) {
            recognition.stop()
            return
        }

        try {
            recognition.start()
        } catch (error) {
            this.setMicStatus('Kon microfoon niet starten.')
        }
    }

    handleSpeechStart() {
        const form = this.form
        form.state.isListening = true

        if (form.state.$mic) {
            form.state.$mic.setAttribute('aria-pressed', 'true')
        }

        this.setMicStatus('Luisteren...')
    }

    handleSpeechEnd() {
        const form = this.form
        form.state.isListening = false

        if (form.state.$mic) {
            form.state.$mic.setAttribute('aria-pressed', 'false')
        }

        this.setMicStatus('Gestopt')
    }

    /**
     * @param {SpeechRecognitionErrorEvent} event
     */
    handleSpeechError(event) {
        const form = this.form
        form.state.isListening = false

        if (form.state.$mic) {
            form.state.$mic.setAttribute('aria-pressed', 'false')
        }

        const errorCode = event && event.error ? event.error : ''

        if (errorCode === 'not-allowed') {
            this.setMicStatus('Geen toestemming voor de microfoon.')
            return
        }

        if (errorCode === 'network') {
            this.setMicStatus('Geen netwerk voor spraakherkenning.')
            return
        }

        if (errorCode === 'aborted' || errorCode === 'no-speech') {
            this.setMicStatus('Gestopt')
            return
        }

        this.setMicStatus('Spraakherkenning mislukt.')
    }

    /**
     * @param {SpeechRecognitionEvent} event
     */
    handleSpeechResult(event) {
        const form = this.form
        const {$messageInput} = form.state

        if (!($messageInput instanceof HTMLTextAreaElement || $messageInput instanceof HTMLInputElement)) {
            return
        }

        if (form.state.chatStep !== form.STEP_MESSAGE) {
            return
        }

        const transcript = Array.from(event.results || [])
            .map((result) => (result[0] && result[0].transcript) ? result[0].transcript : '')
            .join(' ')
            .trim()

        if (!transcript) {
            return
        }

        const current = $messageInput.value
        const needsSpace = current.length > 0 && !/\s$/.test(current)
        $messageInput.value = current + (needsSpace ? ' ' : '') + transcript
        $messageInput.dispatchEvent(new Event('input', {bubbles: true}))
        form.syncSubmitGate()
    }

    /**
     * @param {string} message
     */
    setMicStatus(message) {
        if (this.form.state.$micLive) {
            this.form.state.$micLive.textContent = message
        }
    }
}
