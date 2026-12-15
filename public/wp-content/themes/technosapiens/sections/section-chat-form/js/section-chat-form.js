/**
 * SectionChatForm
 * Progressive enhancement for the Gravity Forms chatbot UI.
 * Keeps GF conditional logic as source of truth for field availability;
 * only sequences presentation of fields GF has already shown.
 */
class SectionChatForm {
    SECTION_CLASS = 'section-chat-form'
    ENHANCED_CLASS = 'section-chat-form--enhanced'
    SUBMIT_ICON_CLASS = 'section-chat-form__submit-icon'
    STEP_MESSAGE = 'message'
    STEP_NAME = 'name'
    STEP_EMAIL = 'email'
    STEP_PHONE = 'phone'

    MESSAGE_SELECTOR = '.ts-chat-message'
    NAME_SELECTOR = '.ts-chat-name'
    EMAIL_SELECTOR = '.ts-chat-email'
    PHONE_SELECTOR = '.ts-chat-phone'
    TOPIC_FIELD_SELECTOR = '.ts-chat-topic'
    TOPIC_BUTTON_SELECTOR = '.section-chat-form__topic'
    MIC_SELECTOR = '.section-chat-form__mic'
    HINT_SELECTOR = '.section-chat-form__hint'
    MIC_LIVE_SELECTOR = '[id^="section-chat-form-mic-"]'
    SKIP_SELECTOR = '[data-skip-phone]'
    TRANSCRIPT_SELECTOR = '[data-transcript]'
    SUBMIT_SELECTOR = '.gform_button, .gform-button, button[type="submit"]'
    SUBMIT_ICON_URL = ''

    /**
     * @param {Element} $section
     */
    constructor($section) {
        if (!($section instanceof Element)) {
            throw new Error('Missing required parameter `$section` in SectionChatForm')
        }

        this.state = {
            $section,
            $formWrap: $section.querySelector('.section-chat-form__form'),
            $mic: $section.querySelector(this.MIC_SELECTOR),
            $hint: $section.querySelector(this.HINT_SELECTOR),
            $micLive: $section.querySelector(this.MIC_LIVE_SELECTOR),
            $skip: $section.querySelector(this.SKIP_SELECTOR),
            $transcript: $section.querySelector(this.TRANSCRIPT_SELECTOR),
            $topicButtons: Array.from($section.querySelectorAll(this.TOPIC_BUTTON_SELECTOR)),
            $messageField: null,
            $nameField: null,
            $emailField: null,
            $phoneField: null,
            $topicField: null,
            $messageInput: null,
            $nameInput: null,
            $emailInput: null,
            $phoneInput: null,
            $topicInput: null,
            $submit: null,
            selectedTopicSlug: '',
            recognition: null,
            isListening: false,
            chatStep: this.STEP_MESSAGE,
            messageCommitted: false,
            nameCommitted: false,
            emailCommitted: false,
            phoneCommitted: false,
            allowNativeSubmit: false
        }

        this.SUBMIT_ICON_URL = $section.getAttribute('data-send-icon') || ''
        this.handleSubmitClick = this.handleSubmitClick.bind(this)
        this.handleFormSubmit = this.handleFormSubmit.bind(this)
        this.handleComposerKeydown = this.handleComposerKeydown.bind(this)
        this.handleSkipPhoneClick = this.handleSkipPhoneClick.bind(this)

        this.init()
    }

    /**
     * Enable enhanced mode and bind form behaviour.
     */
    init() {
        this.state.$section.classList.add(this.ENHANCED_CLASS)
        this.bindForm()
        this.initTopics()
        this.initMic()
        this.initSkipPhone()
        this.bindGformPostRender()
        this.bindGformConditionalLogic()
        this.syncChatStep()
    }

    /**
     * Re-query GF nodes and attach listeners after render / AJAX validation.
     */
    bindForm() {
        const {$formWrap} = this.state

        if (!($formWrap instanceof Element)) {
            return
        }

        this.state.$messageField = $formWrap.querySelector(this.MESSAGE_SELECTOR)
        this.state.$nameField = $formWrap.querySelector(this.NAME_SELECTOR)
        this.state.$emailField = $formWrap.querySelector(this.EMAIL_SELECTOR)
        this.state.$phoneField = $formWrap.querySelector(this.PHONE_SELECTOR)
        this.state.$topicField = $formWrap.querySelector(this.TOPIC_FIELD_SELECTOR)
        this.state.$messageInput = this.getFieldControl(this.state.$messageField)
        this.state.$nameInput = this.getFieldControl(this.state.$nameField)
        this.state.$emailInput = this.getFieldControl(this.state.$emailField)
        this.state.$phoneInput = this.getFieldControl(this.state.$phoneField)
        this.state.$topicInput = this.getFieldControl(this.state.$topicField)
        this.state.$submit = $formWrap.querySelector(this.SUBMIT_SELECTOR)

        this.compactMessageField()
        this.decorateSubmitButton()
        this.syncTopicField()
        this.addFieldListeners()
        this.bindSubmitInterception()
        this.syncChatStep()
        this.syncSubmitGate()
    }

    /**
     * Force the GF textarea into a single-line chat pill (rows=10 from GF blows the layout).
     */
    compactMessageField() {
        const {$messageInput} = this.state

        if (!($messageInput instanceof HTMLTextAreaElement)) {
            return
        }

        $messageInput.rows = 1
        $messageInput.style.height = ''
        $messageInput.style.minHeight = ''
    }

    /**
     * @param {Element|null} $field
     * @returns {HTMLInputElement|HTMLTextAreaElement|null}
     */
    getFieldControl($field) {
        if (!($field instanceof Element)) {
            return null
        }

        const $control = $field.querySelector('textarea, input:not([type="hidden"])')
            || $field.querySelector('input[type="hidden"]')

        if ($control instanceof HTMLInputElement || $control instanceof HTMLTextAreaElement) {
            return $control
        }

        return null
    }

    /**
     * Hide GF submit label visually and inject send icon once.
     */
    decorateSubmitButton() {
        const {$submit} = this.state

        if (!($submit instanceof HTMLElement)) {
            return
        }

        if (!$submit.querySelector('.ts-button__text') && $submit.childNodes.length) {
            const labelText = Array.from($submit.childNodes)
                .filter(($node) => $node.nodeType === Node.TEXT_NODE)
                .map(($node) => $node.textContent.trim())
                .filter(Boolean)
                .join(' ')

            if (labelText) {
                Array.from($submit.childNodes).forEach(($node) => {
                    if ($node.nodeType === Node.TEXT_NODE) {
                        $submit.removeChild($node)
                    }
                })

                const $label = document.createElement('span')
                $label.className = 'ts-button__text'
                $label.textContent = labelText
                $submit.appendChild($label)
            }
        }

        if ($submit instanceof HTMLInputElement && $submit.value) {
            $submit.setAttribute('aria-label', $submit.value)
            $submit.value = ''
        }

        if ($submit.querySelector(`.${this.SUBMIT_ICON_CLASS}`)) {
            return
        }

        if (this.SUBMIT_ICON_URL) {
            const $icon = document.createElement('img')
            $icon.className = this.SUBMIT_ICON_CLASS
            $icon.src = this.SUBMIT_ICON_URL
            $icon.width = 13
            $icon.height = 16
            $icon.alt = ''
            $icon.setAttribute('aria-hidden', 'true')
            $icon.decoding = 'async'
            $submit.appendChild($icon)
            return
        }

        const $icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg')
        $icon.setAttribute('class', this.SUBMIT_ICON_CLASS)
        $icon.setAttribute('viewBox', '0 0 12.5934 15.9756')
        $icon.setAttribute('width', '13')
        $icon.setAttribute('height', '16')
        $icon.setAttribute('aria-hidden', 'true')
        $icon.setAttribute('focusable', 'false')

        const $path = document.createElementNS('http://www.w3.org/2000/svg', 'path')
        $path.setAttribute('d', 'M6.43262 0.000976562C6.44627 0.00125246 6.45999 0.000103885 6.47363 0.000976562C6.47527 0.00108343 6.47687 0.00183763 6.47852 0.00195312C6.4821 0.00220151 6.48567 0.00263999 6.48926 0.00292969C6.50203 0.00395821 6.51472 0.00529812 6.52734 0.00683594C6.53812 0.00815285 6.54883 0.0100248 6.55957 0.0117188C6.56412 0.0124396 6.56871 0.0128839 6.57324 0.0136719C6.591 0.0167401 6.60857 0.0203565 6.62598 0.0244141C6.6319 0.0257932 6.63766 0.0278003 6.64355 0.0292969C6.65274 0.0316329 6.66178 0.0344916 6.6709 0.0371094C6.68202 0.0403024 6.69315 0.0432834 6.7041 0.046875C6.71955 0.0519316 6.73478 0.0575871 6.75 0.0634766C6.76584 0.0696144 6.78147 0.0760437 6.79688 0.0830078C6.7982 0.0836068 6.79946 0.0843554 6.80078 0.0849609C6.81414 0.0910617 6.82771 0.096759 6.84082 0.103516C6.85379 0.110217 6.8663 0.117716 6.87891 0.125C6.88658 0.12943 6.89477 0.133032 6.90234 0.137695L6.93457 0.15918C6.94056 0.163226 6.94625 0.167694 6.95215 0.171875C6.95994 0.177403 6.96793 0.182679 6.97559 0.188477C6.9787 0.190836 6.98128 0.193886 6.98438 0.196289C6.99756 0.206529 7.01083 0.21662 7.02344 0.227539C7.02951 0.232793 7.03602 0.237726 7.04199 0.243164L12.2891 5.02441C12.6698 5.37136 12.6974 5.96098 12.3506 6.3418C12.0036 6.72263 11.4131 6.7503 11.0322 6.40332L7.34668 3.04492V15.042C7.34668 15.5572 6.92828 15.9756 6.41309 15.9756C5.898 15.9754 5.48047 15.5571 5.48047 15.042V2.98438L1.5459 6.41699C1.15766 6.75548 0.568124 6.71531 0.229492 6.32715C-0.10911 5.93894 -0.0687954 5.34943 0.319336 5.01074L5.7998 0.229492C5.80399 0.225843 5.80827 0.222312 5.8125 0.21875C5.82295 0.209943 5.83389 0.201707 5.84473 0.193359C5.85471 0.185661 5.86477 0.17814 5.875 0.170898C5.89017 0.160158 5.90605 0.150463 5.92188 0.140625C5.92948 0.135901 5.93662 0.130463 5.94434 0.125977C5.95077 0.122231 5.95737 0.118812 5.96387 0.115234C5.97317 0.110109 5.9827 0.105399 5.99219 0.100586C6.00586 0.0936714 6.01927 0.0862813 6.0332 0.0800781C6.03586 0.0788943 6.03835 0.0773294 6.04102 0.0761719C6.04383 0.0749449 6.04697 0.074442 6.0498 0.0732422L6.10645 0.0517578H6.10352C6.11412 0.0480379 6.12504 0.0453147 6.13574 0.0419922C6.17814 0.0287945 6.22185 0.0187921 6.2666 0.0117188C6.27083 0.0110474 6.27506 0.0103788 6.2793 0.00976562C6.28906 0.00836158 6.29881 0.00695273 6.30859 0.00585938C6.32024 0.00455744 6.33198 0.00379855 6.34375 0.00292969C6.35384 0.00217586 6.36392 0.00140392 6.37402 0.000976562C6.37826 0.000802121 6.38248 0.000116902 6.38672 0H6.41309C6.41953 1.48869e-08 6.4262 0.000846487 6.43262 0.000976562Z')
        $path.setAttribute('fill', 'currentColor')
        $icon.appendChild($path)
        $submit.appendChild($icon)
    }

    /**
     * Bind input listeners once per control instance.
     */
    addFieldListeners() {
        const {$messageInput, $nameInput, $emailInput, $phoneInput, $formWrap} = this.state

        if ($messageInput && !$messageInput.dataset.tsChatBound) {
            $messageInput.dataset.tsChatBound = '1'
            $messageInput.addEventListener('input', this.handleMessageInput.bind(this))
        }

        if ($nameInput && !$nameInput.dataset.tsChatBound) {
            $nameInput.dataset.tsChatBound = '1'
            $nameInput.addEventListener('input', this.handleContactInput.bind(this))
        }

        if ($emailInput && !$emailInput.dataset.tsChatBound) {
            $emailInput.dataset.tsChatBound = '1'
            $emailInput.addEventListener('input', this.handleContactInput.bind(this))
            $emailInput.addEventListener('blur', this.handleEmailBlur.bind(this))
        }

        if ($phoneInput && !$phoneInput.dataset.tsChatBound) {
            $phoneInput.dataset.tsChatBound = '1'
            $phoneInput.addEventListener('input', this.handleContactInput.bind(this))
        }

        if ($formWrap instanceof Element && !$formWrap.dataset.tsChatKeyBound) {
            $formWrap.dataset.tsChatKeyBound = '1'
            $formWrap.addEventListener('keydown', this.handleComposerKeydown)
        }
    }

    /**
     * Intercept send so intermediate chat turns do not submit the GF form.
     */
    bindSubmitInterception() {
        const {$submit, $formWrap} = this.state
        const $form = $formWrap instanceof Element ? $formWrap.querySelector('form') : null

        if ($submit instanceof HTMLElement && !$submit.dataset.tsChatSubmitBound) {
            $submit.dataset.tsChatSubmitBound = '1'
            // Capture before Gravity Forms' inline click handler.
            $submit.addEventListener('click', this.handleSubmitClick, true)
        }

        if ($form instanceof HTMLFormElement && !$form.dataset.tsChatSubmitBound) {
            $form.dataset.tsChatSubmitBound = '1'
            $form.addEventListener('submit', this.handleFormSubmit, true)
        }
    }

    /**
     * @param {KeyboardEvent} event
     */
    handleComposerKeydown(event) {
        if (event.key !== 'Enter' || event.shiftKey) {
            return
        }

        const $target = event.target

        if (!($target instanceof HTMLInputElement || $target instanceof HTMLTextAreaElement)) {
            return
        }

        if ($target.closest('.ts-chat-topic')) {
            return
        }

        event.preventDefault()
        this.advanceChatOrSubmit()
    }

    /**
     * @param {MouseEvent} event
     */
    handleSubmitClick(event) {
        if (this.state.allowNativeSubmit) {
            return
        }

        // Always own the click so intermediate turns never hit GF submit.
        event.preventDefault()
        event.stopPropagation()

        if (typeof event.stopImmediatePropagation === 'function') {
            event.stopImmediatePropagation()
        }

        this.advanceChatOrSubmit()
    }

    /**
     * @param {SubmitEvent} event
     */
    handleFormSubmit(event) {
        if (this.state.allowNativeSubmit) {
            return
        }

        event.preventDefault()
        event.stopPropagation()
        this.advanceChatOrSubmit()
    }

    /**
     * Commit the active answer into the transcript, then show the next GF-visible field.
     */
    advanceChatOrSubmit() {
        const {$messageInput, $nameInput, $emailInput, $phoneInput} = this.state

        if (this.state.chatStep === this.STEP_MESSAGE) {
            const message = $messageInput ? $messageInput.value.trim() : ''

            if (!message) {
                return
            }

            if (!this.state.messageCommitted) {
                this.commitUserTurn('message', message)
            }

            this.state.messageCommitted = true
            this.syncChatStep()

            // GF did not expose follow-up fields: hand off to native GF submit.
            if (this.state.chatStep === this.STEP_MESSAGE) {
                this.submitNativeForm()
                return
            }

            this.focusActiveInput()
            this.syncSubmitGate()
            return
        }

        if (this.state.chatStep === this.STEP_NAME) {
            const name = $nameInput ? $nameInput.value.trim() : ''

            if (!name) {
                return
            }

            if (!this.state.nameCommitted) {
                this.commitUserTurn('name', name)
            }

            this.state.nameCommitted = true
            this.syncChatStep()

            if (this.state.chatStep === this.STEP_NAME) {
                this.submitNativeForm()
                return
            }

            this.focusActiveInput()
            this.syncSubmitGate()
            return
        }

        if (this.state.chatStep === this.STEP_EMAIL) {
            const email = $emailInput ? $emailInput.value.trim() : ''

            if (!this.isValidEmail(email)) {
                this.handleEmailBlur()
                return
            }

            if (!this.state.emailCommitted) {
                this.commitUserTurn('email', email)
            }

            this.state.emailCommitted = true
            // Let GF conditional logic re-evaluate phone visibility from the email value.
            $emailInput.dispatchEvent(new Event('change', {bubbles: true}))
            $emailInput.dispatchEvent(new Event('keyup', {bubbles: true}))
            this.syncChatStep()

            if (this.state.chatStep !== this.STEP_EMAIL) {
                this.focusActiveInput()
                this.syncSubmitGate()
                return
            }

            if (!this.state.$phoneField) {
                this.submitNativeForm()
                return
            }

            // Phone exists but GF may still be applying rules — wait one tick.
            window.setTimeout(() => {
                this.syncChatStep()

                if (this.state.chatStep === this.STEP_EMAIL) {
                    this.submitNativeForm()
                    return
                }

                this.focusActiveInput()
                this.syncSubmitGate()
            }, 50)
            return
        }

        if (this.state.chatStep === this.STEP_PHONE) {
            const phone = $phoneInput ? $phoneInput.value.trim() : ''

            // Phone is optional in GF; empty answer still finishes the chat.
            if (phone && !this.state.phoneCommitted) {
                this.commitUserTurn('phone', phone)
            }

            this.state.phoneCommitted = true
            this.submitNativeForm()
        }
    }

    /**
     * Let Gravity Forms handle the real AJAX submit.
     */
    submitNativeForm() {
        const {$submit} = this.state

        this.state.allowNativeSubmit = true
        this.syncSubmitGate()

        window.setTimeout(() => {
            if ($submit instanceof HTMLElement) {
                if ('disabled' in $submit) {
                    $submit.disabled = false
                }

                $submit.click()
                return
            }

            const $form = this.state.$formWrap instanceof Element
                ? this.state.$formWrap.querySelector('form')
                : null

            if ($form instanceof HTMLFormElement) {
                $form.requestSubmit()
            }
        }, 0)
    }

    /**
     * Decide which single field the composer shows, without changing GF show/hide rules.
     */
    syncChatStep() {
        const nameGfVisible = this.isGfFieldAvailable(this.state.$nameField)
        const emailGfVisible = this.isGfFieldAvailable(this.state.$emailField)
        const phoneGfVisible = this.isGfFieldAvailable(this.state.$phoneField)

        // If GF hides contact fields again (message cleared), reset chat progress.
        if (!nameGfVisible && !emailGfVisible && !phoneGfVisible && !this.hasMessageValue()) {
            this.resetChatProgress()
        }

        let nextStep = this.STEP_MESSAGE

        if (this.state.messageCommitted) {
            if (nameGfVisible && !this.state.nameCommitted) {
                nextStep = this.STEP_NAME
            } else if (emailGfVisible && !this.state.emailCommitted) {
                nextStep = this.STEP_EMAIL
            } else if (phoneGfVisible && !this.state.phoneCommitted) {
                nextStep = this.STEP_PHONE
            } else if (phoneGfVisible) {
                nextStep = this.STEP_PHONE
            } else if (emailGfVisible) {
                nextStep = this.STEP_EMAIL
            } else if (nameGfVisible) {
                nextStep = this.STEP_NAME
            }
        }

        this.state.chatStep = nextStep
        this.applyStepClasses()
        this.syncFieldInertState()
        this.ensureBotPromptForStep(nextStep)
        this.syncMicVisibility()
        this.syncTopicsVisibility()
        this.syncSkipVisibility()
        this.positionSubmitOnActiveField()
    }

    /**
     * Keep inactive fields out of tab order without fighting GF display rules.
     */
    syncFieldInertState() {
        const {chatStep, $messageField, $nameField, $emailField, $phoneField} = this.state
        const fields = [
            {step: this.STEP_MESSAGE, $field: $messageField},
            {step: this.STEP_NAME, $field: $nameField},
            {step: this.STEP_EMAIL, $field: $emailField},
            {step: this.STEP_PHONE, $field: $phoneField}
        ]

        fields.forEach(({step, $field}) => {
            if (!($field instanceof HTMLElement)) {
                return
            }

            if (step === chatStep) {
                $field.removeAttribute('inert')
                return
            }

            $field.setAttribute('inert', '')
        })
    }

    /**
     * Clear committed turns when GF conditional logic collapses contact fields.
     */
    resetChatProgress() {
        this.state.messageCommitted = false
        this.state.nameCommitted = false
        this.state.emailCommitted = false
        this.state.phoneCommitted = false
        this.state.allowNativeSubmit = false
        this.clearTranscript()
    }

    /**
     * @returns {boolean}
     */
    hasMessageValue() {
        const {$messageInput} = this.state
        return Boolean($messageInput && $messageInput.value.trim().length > 0)
    }

    /**
     * Map chat step to BEM modifiers. GF visibility stays untouched.
     */
    applyStepClasses() {
        const {$section, chatStep} = this.state

        $section.classList.toggle('section-chat-form--step-message', chatStep === this.STEP_MESSAGE)
        $section.classList.toggle('section-chat-form--step-name', chatStep === this.STEP_NAME)
        $section.classList.toggle('section-chat-form--step-email', chatStep === this.STEP_EMAIL)
        $section.classList.toggle('section-chat-form--step-phone', chatStep === this.STEP_PHONE)
        $section.classList.toggle('section-chat-form--chatting', chatStep !== this.STEP_MESSAGE)
    }

    /**
     * Append a bot question bubble once per step using the GF field label.
     * @param {string} step
     */
    ensureBotPromptForStep(step) {
        if (step === this.STEP_NAME) {
            this.ensureBotTurn('name', this.getFieldPrompt(this.state.$nameField, 'Wat is je naam?'))
            return
        }

        if (step === this.STEP_EMAIL) {
            this.ensureBotTurn('email', this.getFieldPrompt(this.state.$emailField, 'Wat is je e-mailadres?'))
            return
        }

        if (step === this.STEP_PHONE) {
            this.ensureBotTurn('phone', this.getFieldPrompt(this.state.$phoneField, 'Mag ik je terugbellen?'))
        }
    }

    /**
     * @param {Element|null} $field
     * @param {string} fallback
     * @returns {string}
     */
    getFieldPrompt($field, fallback) {
        if (!($field instanceof Element)) {
            return fallback
        }

        const $labelText = $field.querySelector('.gform-field-label__text, .gfield_label')

        if ($labelText) {
            const text = $labelText.textContent.replace(/\*/g, '').trim()

            if (text) {
                return text
            }
        }

        const $control = this.getFieldControl($field)

        if ($control && $control.getAttribute('placeholder')) {
            return $control.getAttribute('placeholder')
        }

        return fallback
    }

    /**
     * @param {'message'|'name'|'email'} key
     * @param {string} text
     */
    commitUserTurn(key, text) {
        this.appendTranscriptBubble('user', key, text)
    }

    /**
     * @param {'name'|'email'} key
     * @param {string} text
     */
    ensureBotTurn(key, text) {
        const {$transcript} = this.state

        if (!($transcript instanceof HTMLElement)) {
            return
        }

        if ($transcript.querySelector(`[data-turn="bot-${key}"]`)) {
            return
        }

        this.appendTranscriptBubble('bot', key, text)
    }

    /**
     * @param {'bot'|'user'} role
     * @param {string} key
     * @param {string} text
     * @param {boolean} [isError=false]
     */
    appendTranscriptBubble(role, key, text, isError = false) {
        const {$transcript} = this.state

        if (!($transcript instanceof HTMLElement) || !text) {
            return
        }

        $transcript.hidden = false

        const $row = document.createElement('div')
        $row.className = `section-chat-form__turn section-chat-form__turn--${role}`
        $row.dataset.turn = `${role}-${key}`

        if (isError) {
            $row.classList.add('section-chat-form__turn--error')
        }

        if (role === 'bot') {
            const $stars = document.createElement('img')
            $stars.className = 'section-chat-form__turn-stars'
            $stars.src = this.getStarsUrl()
            $stars.width = 40
            $stars.height = 44
            $stars.alt = ''
            $stars.setAttribute('aria-hidden', 'true')
            $stars.decoding = 'async'
            $row.appendChild($stars)
        }

        const $bubble = document.createElement('p')
        $bubble.className = 'section-chat-form__bubble'
        $bubble.textContent = text
        $row.appendChild($bubble)
        $transcript.appendChild($row)
        $transcript.scrollTop = $transcript.scrollHeight
    }

    /**
     * @returns {string}
     */
    getStarsUrl() {
        const $greetingStars = this.state.$section.querySelector('.section-chat-form__greeting-stars')

        if ($greetingStars instanceof HTMLImageElement && $greetingStars.src) {
            return $greetingStars.src
        }

        return ''
    }

    clearTranscript() {
        const {$transcript} = this.state

        if (!($transcript instanceof HTMLElement)) {
            return
        }

        $transcript.innerHTML = ''
        $transcript.hidden = true
    }

    focusActiveInput() {
        const map = {
            [this.STEP_MESSAGE]: this.state.$messageInput,
            [this.STEP_NAME]: this.state.$nameInput,
            [this.STEP_EMAIL]: this.state.$emailInput,
            [this.STEP_PHONE]: this.state.$phoneInput
        }
        const $input = map[this.state.chatStep]

        if (!($input instanceof HTMLElement)) {
            return
        }

        window.requestAnimationFrame(() => {
            window.requestAnimationFrame(() => {
                $input.focus({preventScroll: false})
            })
        })
    }

    /**
     * Keep the send button anchored to the active composer field.
     */
    positionSubmitOnActiveField() {
        const {$submit, $messageField, $nameField, $emailField, $phoneField, chatStep} = this.state

        if (!($submit instanceof HTMLElement)) {
            return
        }

        const fieldMap = {
            [this.STEP_MESSAGE]: $messageField,
            [this.STEP_NAME]: $nameField,
            [this.STEP_EMAIL]: $emailField,
            [this.STEP_PHONE]: $phoneField
        }
        const $activeField = fieldMap[chatStep]

        if (!($activeField instanceof HTMLElement)) {
            return
        }

        const $footer = $submit.closest('.gform_footer, .gform_page_footer')

        if (!($footer instanceof HTMLElement)) {
            return
        }

        if ($activeField.contains($footer)) {
            return
        }

        $activeField.appendChild($footer)
    }

    syncMicVisibility() {
        const {$mic, chatStep} = this.state

        if (!($mic instanceof HTMLElement)) {
            return
        }

        if (chatStep !== this.STEP_MESSAGE) {
            $mic.setAttribute('hidden', '')
            return
        }

        if (this.state.recognition) {
            $mic.removeAttribute('hidden')
        }
    }

    syncTopicsVisibility() {
        const {$section, chatStep} = this.state
        const $topics = $section.querySelector('.section-chat-form__topics')

        if (!($topics instanceof HTMLElement)) {
            return
        }

        $topics.hidden = chatStep !== this.STEP_MESSAGE
    }

    /**
     * Optional phone skip — only on the phone step.
     */
    initSkipPhone() {
        const {$skip} = this.state

        if (!($skip instanceof HTMLElement)) {
            return
        }

        $skip.addEventListener('click', this.handleSkipPhoneClick)
        this.syncSkipVisibility()
    }

    syncSkipVisibility() {
        const {$skip, chatStep} = this.state

        if (!($skip instanceof HTMLElement)) {
            return
        }

        if (chatStep === this.STEP_PHONE) {
            $skip.hidden = false
            return
        }

        $skip.hidden = true
    }

    /**
     * @param {Event} event
     */
    handleSkipPhoneClick(event) {
        event.preventDefault()

        if (this.state.chatStep !== this.STEP_PHONE) {
            return
        }

        const {$phoneInput, $skip} = this.state

        if ($phoneInput instanceof HTMLInputElement || $phoneInput instanceof HTMLTextAreaElement) {
            $phoneInput.value = ''
            $phoneInput.dispatchEvent(new Event('input', {bubbles: true}))
        }

        const skipLabel = $skip instanceof HTMLElement
            ? $skip.textContent.replace(/\s+/g, ' ').trim()
            : 'Liever niet'

        if (skipLabel && !this.state.phoneCommitted) {
            this.commitUserTurn('phone', skipLabel)
        }

        this.state.phoneCommitted = true
        this.submitNativeForm()
    }

    /**
     * @param {Event} event
     */
    handleMessageInput(event) {
        // Clearing the message must let GF conditional logic hide contact fields again.
        if (!this.hasMessageValue() && this.state.messageCommitted) {
            this.resetChatProgress()
            this.state.chatStep = this.STEP_MESSAGE
            this.applyStepClasses()
            this.syncMicVisibility()
            this.syncTopicsVisibility()
        }

        this.syncSubmitGate()
    }

    /**
     * @param {Event} event
     */
    handleContactInput(event) {
        this.syncSubmitGate()
    }

    /**
     * Set aria-invalid on email only after blur when invalid.
     */
    handleEmailBlur() {
        const {$emailInput} = this.state

        if (!($emailInput instanceof HTMLInputElement)) {
            return
        }

        const value = $emailInput.value.trim()

        if (!value) {
            $emailInput.removeAttribute('aria-invalid')
            return
        }

        if (this.isValidEmail(value)) {
            $emailInput.removeAttribute('aria-invalid')
            return
        }

        $emailInput.setAttribute('aria-invalid', 'true')
    }

    /**
     * Enable send for the active chat step only. Final GF validation still runs on submit.
     */
    syncSubmitGate() {
        const {$submit, $hint, $messageInput, $nameInput, $emailInput, chatStep} = this.state

        if (!($submit instanceof HTMLButtonElement) && !($submit instanceof HTMLInputElement)) {
            return
        }

        let isValid = false

        if (chatStep === this.STEP_MESSAGE) {
            isValid = Boolean($messageInput && $messageInput.value.trim().length > 0)
        } else if (chatStep === this.STEP_NAME) {
            isValid = Boolean($nameInput && $nameInput.value.trim().length > 0)
        } else if (chatStep === this.STEP_EMAIL) {
            isValid = this.isValidEmail($emailInput ? $emailInput.value.trim() : '')
        } else if (chatStep === this.STEP_PHONE) {
            // Optional GF field: send is always allowed (skip or answer).
            isValid = true
        }

        $submit.disabled = !isValid

        if ($hint instanceof HTMLElement) {
            if (isValid) {
                $hint.setAttribute('hidden', '')
                $submit.removeAttribute('aria-describedby')
            } else {
                $hint.removeAttribute('hidden')

                if ($hint.id) {
                    $submit.setAttribute('aria-describedby', $hint.id)
                }
            }
        }
    }

    /**
     * Whether GF currently exposes the field (conditional logic / visibility).
     * Does not force show/hide — only reads GF's result.
     * @param {Element|null} $field
     * @returns {boolean}
     */
    isGfFieldAvailable($field) {
        if (!($field instanceof HTMLElement)) {
            return false
        }

        if ($field.classList.contains('gfield_visibility_hidden')) {
            return false
        }

        if ($field.style.display === 'none') {
            return false
        }

        if ($field.getAttribute('aria-hidden') === 'true') {
            return false
        }

        // GF often toggles display via inline style / gf_invisible without removing from layout tree.
        if ($field.classList.contains('gf_invisible')) {
            return false
        }

        return true
    }

    /**
     * @param {Element|null} $field
     * @returns {boolean}
     */
    isFieldVisiblyRequired($field) {
        if (!this.isGfFieldAvailable($field)) {
            return false
        }

        if (!($field instanceof HTMLElement)) {
            return false
        }

        if ($field.hasAttribute('hidden')) {
            return false
        }

        return $field.getClientRects().length > 0
    }

    /**
     * @param {string} value
     * @returns {boolean}
     */
    isValidEmail(value) {
        if (!value) {
            return false
        }

        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)
    }

    /**
     * Topic pills: aria-pressed, optional ?topic= allowlist, and message prefill.
     */
    initTopics() {
        this.state.$topicButtons.forEach(($button) => {
            $button.addEventListener('click', this.handleTopicClick.bind(this, $button))
        })

        const topicFromUrl = new URLSearchParams(window.location.search).get('topic')

        if (!topicFromUrl) {
            return
        }

        const $match = this.state.$topicButtons.find(($button) => {
            return $button.getAttribute('data-topic-slug') === topicFromUrl
        })

        if ($match) {
            this.selectTopic($match)
        }
    }

    /**
     * @param {HTMLElement} $button
     * @param {Event} event
     */
    handleTopicClick($button, event) {
        event.preventDefault()

        const isPressed = $button.getAttribute('aria-pressed') === 'true'

        if (isPressed) {
            this.clearTopicSelection()
            return
        }

        this.selectTopic($button)
    }

    /**
     * @param {HTMLElement} $button
     */
    selectTopic($button) {
        this.state.$topicButtons.forEach(($topicButton) => {
            $topicButton.setAttribute('aria-pressed', $topicButton === $button ? 'true' : 'false')
        })

        this.state.selectedTopicSlug = $button.getAttribute('data-topic-slug') || ''
        this.syncTopicField()
        this.prefillMessageFromTopic($button)
    }

    /**
     * Prefill the message field with the topic label when empty or still a prior topic label.
     * @param {HTMLElement} $button
     */
    prefillMessageFromTopic($button) {
        const {$messageInput, $topicButtons} = this.state

        if (!($messageInput instanceof HTMLTextAreaElement || $messageInput instanceof HTMLInputElement)) {
            return
        }

        const label = ($button.getAttribute('data-topic-label') || '').trim()

        if (!label) {
            return
        }

        const current = $messageInput.value.trim()
        const topicLabels = $topicButtons.map(($topicButton) => {
            return ($topicButton.getAttribute('data-topic-label') || '').trim()
        }).filter(Boolean)

        if (!current || topicLabels.includes(current)) {
            $messageInput.value = label
            $messageInput.dispatchEvent(new Event('input', {bubbles: true}))
            this.syncSubmitGate()
        }
    }

    /**
     * Deselect all topic pills and clear the hidden field.
     */
    clearTopicSelection() {
        this.state.$topicButtons.forEach(($topicButton) => {
            $topicButton.setAttribute('aria-pressed', 'false')
        })

        this.state.selectedTopicSlug = ''
        this.syncTopicField()
    }

    /**
     * Write the selected topic label into the optional GF topic field.
     */
    syncTopicField() {
        const {$topicInput, $topicButtons, selectedTopicSlug} = this.state

        if (!($topicInput instanceof HTMLInputElement || $topicInput instanceof HTMLTextAreaElement)) {
            return
        }

        if (!selectedTopicSlug) {
            $topicInput.value = ''
            $topicInput.dispatchEvent(new Event('input', {bubbles: true}))
            return
        }

        const $selected = $topicButtons.find(($button) => {
            return $button.getAttribute('data-topic-slug') === selectedTopicSlug
        })

        const label = $selected ? ($selected.getAttribute('data-topic-label') || '') : ''
        $topicInput.value = label
        $topicInput.dispatchEvent(new Event('input', {bubbles: true}))
    }

    /**
     * Web Speech mic — hidden when unsupported.
     */
    initMic() {
        const {$mic} = this.state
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

        this.state.recognition = recognition
        this.syncMicVisibility()
        $mic.addEventListener('click', this.handleMicClick.bind(this))
    }

    /**
     * @param {Event} event
     */
    handleMicClick(event) {
        event.preventDefault()

        const {recognition, isListening} = this.state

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
        this.state.isListening = true

        if (this.state.$mic) {
            this.state.$mic.setAttribute('aria-pressed', 'true')
        }

        this.setMicStatus('Luisteren...')
    }

    handleSpeechEnd() {
        this.state.isListening = false

        if (this.state.$mic) {
            this.state.$mic.setAttribute('aria-pressed', 'false')
        }

        this.setMicStatus('Gestopt')
    }

    /**
     * @param {SpeechRecognitionErrorEvent} event
     */
    handleSpeechError(event) {
        this.state.isListening = false

        if (this.state.$mic) {
            this.state.$mic.setAttribute('aria-pressed', 'false')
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
        const {$messageInput} = this.state

        if (!($messageInput instanceof HTMLTextAreaElement || $messageInput instanceof HTMLInputElement)) {
            return
        }

        if (this.state.chatStep !== this.STEP_MESSAGE) {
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
        this.syncSubmitGate()
    }

    /**
     * @param {string} message
     */
    setMicStatus(message) {
        if (this.state.$micLive) {
            this.state.$micLive.textContent = message
        }
    }

    /**
     * Re-bind after GF AJAX validation re-renders the form.
     */
    bindGformPostRender() {
        if (typeof window.jQuery === 'undefined') {
            return
        }

        window.jQuery(document).on('gform_post_render', () => {
            if (!(this.state.$formWrap instanceof Element)) {
                return
            }

            if (!this.state.$formWrap.querySelector('form')) {
                return
            }

            // Validation re-render: keep transcript, allow retry through GF again.
            this.state.allowNativeSubmit = false
            this.state.phoneCommitted = false
            this.bindForm()
            this.syncGravityValidationAsChat()
        })
    }

    /**
     * Rebuild committed flags from GF values after a validation re-render.
     */
    restoreCommittedFlagsFromValues() {
        const {$messageInput, $nameInput, $emailInput, $phoneInput} = this.state

        this.state.messageCommitted = Boolean($messageInput && $messageInput.value.trim())
        this.state.nameCommitted = Boolean($nameInput && $nameInput.value.trim())
        this.state.emailCommitted = Boolean($emailInput && $emailInput.value.trim())
        this.state.phoneCommitted = false

        if (this.state.messageCommitted) {
            this.ensureUserTurn('message', $messageInput.value.trim())
        }

        if (this.state.nameCommitted) {
            this.ensureUserTurn('name', $nameInput.value.trim())
        }

        if (this.state.emailCommitted) {
            this.ensureUserTurn('email', $emailInput.value.trim())
        }

        if ($phoneInput && $phoneInput.value.trim()) {
            this.ensureUserTurn('phone', $phoneInput.value.trim())
        }
    }

    /**
     * Surface Gravity Forms validation copy as chatbot replies.
     */
    syncGravityValidationAsChat() {
        const {$formWrap} = this.state

        if (!($formWrap instanceof Element)) {
            return
        }

        const hasValidation = Boolean(
            $formWrap.querySelector('.gform_validation_error, .gfield_error, .gfield--error, .gfield_validation_message')
        )

        if (!hasValidation) {
            return
        }

        this.restoreCommittedFlagsFromValues()

        const fieldErrors = [
            {key: 'message', $field: this.state.$messageField, step: this.STEP_MESSAGE},
            {key: 'name', $field: this.state.$nameField, step: this.STEP_NAME},
            {key: 'email', $field: this.state.$emailField, step: this.STEP_EMAIL},
            {key: 'phone', $field: this.state.$phoneField, step: this.STEP_PHONE}
        ]

        let firstErrorStep = null

        fieldErrors.forEach(({key, $field, step}) => {
            const message = this.getFieldValidationMessage($field)

            if (!message) {
                return
            }

            this.replaceBotErrorTurn(key, message)

            if (!firstErrorStep) {
                firstErrorStep = step
            }
        })

        if (!firstErrorStep) {
            const summary = this.getFormValidationSummary()

            if (summary) {
                this.replaceBotErrorTurn('form', summary)
            }
        }

        if (firstErrorStep === this.STEP_MESSAGE) {
            this.state.messageCommitted = false
        } else if (firstErrorStep === this.STEP_NAME) {
            this.state.nameCommitted = false
        } else if (firstErrorStep === this.STEP_EMAIL) {
            this.state.emailCommitted = false
        } else if (firstErrorStep === this.STEP_PHONE) {
            this.state.phoneCommitted = false
        }

        this.syncChatStep()
        this.focusActiveInput()
        this.syncSubmitGate()
    }

    /**
     * @param {Element|null} $field
     * @returns {string}
     */
    getFieldValidationMessage($field) {
        if (!($field instanceof Element)) {
            return ''
        }

        const $message = $field.querySelector('.gfield_validation_message, .validation_message')

        if (!($message instanceof HTMLElement)) {
            return ''
        }

        return $message.textContent.replace(/\s+/g, ' ').trim()
    }

    /**
     * @returns {string}
     */
    getFormValidationSummary() {
        const {$formWrap} = this.state

        if (!($formWrap instanceof Element)) {
            return ''
        }

        const $summary = $formWrap.querySelector(
            '.gform_validation_errors, .validation_error, .gform_submission_error, .component-alert, [role="alert"]'
        )

        if (!($summary instanceof HTMLElement)) {
            return ''
        }

        return $summary.textContent.replace(/\s+/g, ' ').trim()
    }

    /**
     * @param {string} key
     * @param {string} text
     */
    ensureUserTurn(key, text) {
        const {$transcript} = this.state

        if (!($transcript instanceof HTMLElement) || !text) {
            return
        }

        if ($transcript.querySelector(`[data-turn="user-${key}"]`)) {
            return
        }

        this.appendTranscriptBubble('user', key, text)
    }

    /**
     * Replace any previous GF error bubble for this field with the latest message.
     * @param {string} key
     * @param {string} text
     */
    replaceBotErrorTurn(key, text) {
        const {$transcript} = this.state

        if (!($transcript instanceof HTMLElement) || !text) {
            return
        }

        const turnKey = `error-${key}`
        const $existing = $transcript.querySelector(`[data-turn="bot-${turnKey}"]`)

        if ($existing) {
            $existing.remove()
        }

        this.appendTranscriptBubble('bot', turnKey, text, true)
    }

    /**
     * Follow GF conditional logic updates; never override show/hide rules.
     */
    bindGformConditionalLogic() {
        if (typeof window.jQuery === 'undefined') {
            return
        }

        window.jQuery(document).on('gform_post_conditional_logic', () => {
            if (!(this.state.$formWrap instanceof Element)) {
                return
            }

            if (!this.state.$formWrap.querySelector('form')) {
                return
            }

            this.syncChatStep()
            this.syncSubmitGate()
        })
    }
}

document.addEventListener('DOMContentLoaded', () => {
    Array.from(document.querySelectorAll('.section-chat-form')).forEach(($section) => {
        if ($section.querySelector('.section-chat-form__form')) {
            new SectionChatForm($section)
        }
    })
})

export default SectionChatForm
