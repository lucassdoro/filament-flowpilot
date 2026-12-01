function isDiagram(value) {
    if (typeof value !== 'string') {
        return false
    }

    return value.trimStart().startsWith('<svg') && value.includes('content=')
}

function decodeDataUri(dataUri) {
    const separator = dataUri.indexOf(',')
    const header = dataUri.slice(0, separator)
    const payload = dataUri.slice(separator + 1)

    if (!header.endsWith(';base64')) {
        return decodeURIComponent(payload)
    }

    const bytes = Uint8Array.from(atob(payload), (character) => character.charCodeAt(0))

    return new TextDecoder().decode(bytes)
}

function encodeDataUri(svg) {
    const bytes = new TextEncoder().encode(svg)
    const chunkSize = 0x8000
    let binary = ''

    for (let offset = 0; offset < bytes.length; offset += chunkSize) {
        binary += String.fromCharCode(...bytes.subarray(offset, offset + chunkSize))
    }

    return `data:image/svg+xml;base64,${btoa(binary)}`
}

export default function diagramEditorFormComponent({ state, editorUrl, title, fileName, clearConfirmation, closeLabel }) {
    const editorOrigin = new URL(editorUrl, window.location.href).origin

    return {
        state,

        previewSrc: '',

        hasDiagram: false,

        isReady: false,

        overlay: null,

        frame: null,

        closeButton: null,

        returnFocusTo: null,

        pendingExports: 0,

        closesAfterExport: false,

        init() {
            this.handleMessage = this.handleMessage.bind(this)
            this.handleKeydown = this.handleKeydown.bind(this)
            this.refreshPreview()
            this.$watch('state', () => this.refreshPreview())
        },

        destroy() {
            this.close()
        },

        refreshPreview() {
            this.hasDiagram = isDiagram(this.state)
            this.previewSrc = this.hasDiagram ? encodeDataUri(this.state) : ''
        },

        open() {
            if (this.overlay) {
                return
            }

            const url = new URL(editorUrl, window.location.href)

            if (document.documentElement.classList.contains('dark')) {
                url.searchParams.set('dark', '1')
            }

            this.returnFocusTo = document.activeElement

            this.frame = document.createElement('iframe')
            this.frame.src = url.toString()
            this.frame.title = title
            this.frame.className = 'fi-flowpilot-frame'

            this.overlay = document.createElement('div')
            this.overlay.className = 'fi-flowpilot-overlay'
            this.overlay.setAttribute('role', 'dialog')
            this.overlay.setAttribute('aria-modal', 'true')
            this.overlay.setAttribute('aria-label', title)
            this.closeButton = document.createElement('button')
            this.closeButton.type = 'button'
            this.closeButton.className = 'fi-flowpilot-close'
            this.closeButton.textContent = closeLabel
            this.closeButton.addEventListener('click', () => this.close())

            this.overlay.append(this.closeButton, this.frame)

            const modal = this.$root.closest('.fi-modal-window')
            ;(modal ?? document.body).append(this.overlay)

            window.addEventListener('message', this.handleMessage)
            window.addEventListener('keydown', this.handleKeydown)
            document.body.classList.add('fi-flowpilot-open')
            this.frame.focus()
        },

        close() {
            if (!this.overlay) {
                return
            }

            window.removeEventListener('message', this.handleMessage)
            window.removeEventListener('keydown', this.handleKeydown)
            document.body.classList.remove('fi-flowpilot-open')
            this.overlay.remove()
            this.overlay = null
            this.frame = null
            this.closeButton = null
            this.isReady = false
            this.pendingExports = 0
            this.closesAfterExport = false
            this.returnFocusTo?.focus()
        },

        clear() {
            if (!window.confirm(clearConfirmation)) {
                return
            }

            this.state = null
        },

        send(message) {
            this.frame?.contentWindow.postMessage(JSON.stringify(message), editorOrigin)
        },

        handleKeydown(event) {
            if (event.key !== 'Escape' || this.isReady) {
                return
            }

            this.close()
        },

        handleMessage(event) {
            if (!this.frame || event.source !== this.frame.contentWindow || event.origin !== editorOrigin) {
                return
            }

            let message

            try {
                message = JSON.parse(event.data)
            } catch {
                return
            }

            if (message.event === 'init') {
                this.isReady = true
                this.closeButton.remove()
                this.frame.focus()
                this.send({ action: 'load', xml: this.hasDiagram ? this.state : '', title: fileName, autosave: 0 })

                return
            }

            if (message.event === 'save') {
                this.pendingExports++
                this.closesAfterExport ||= Boolean(message.exit)
                this.send({ action: 'export', format: 'xmlsvg', spinKey: 'saving' })

                return
            }

            if (message.event === 'export' && this.pendingExports > 0) {
                this.pendingExports--

                if (typeof message.data === 'string') {
                    this.state = decodeDataUri(message.data)
                }

                if (this.pendingExports > 0) {
                    return
                }

                this.send({ action: 'status', modified: false })

                if (this.closesAfterExport) {
                    this.close()
                }

                return
            }

            if (message.event === 'exit') {
                this.close()
            }
        },
    }
}
