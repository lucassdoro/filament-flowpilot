function decodeDataUri(dataUri) {
    const [header, payload] = dataUri.split(',', 2)

    if (!header.endsWith(';base64')) {
        return decodeURIComponent(payload)
    }

    const bytes = Uint8Array.from(atob(payload), (character) => character.charCodeAt(0))

    return new TextDecoder().decode(bytes)
}

function encodeDataUri(svg) {
    const bytes = new TextEncoder().encode(svg)
    let binary = ''

    bytes.forEach((byte) => {
        binary += String.fromCharCode(byte)
    })

    return `data:image/svg+xml;base64,${btoa(binary)}`
}

export default function diagramEditorFormComponent({ state, editorUrl, title, fileName }) {
    return {
        state,

        isOpen: false,

        frame: null,

        origin: null,

        isExporting: false,

        closesAfterExport: false,

        get hasDiagram() {
            return typeof this.state === 'string' && this.state.trimStart().startsWith('<svg')
        },

        get previewSrc() {
            return this.hasDiagram ? encodeDataUri(this.state) : ''
        },

        init() {
            this.handleMessage = this.handleMessage.bind(this)
        },

        destroy() {
            this.close()
        },

        open() {
            if (this.isOpen) {
                return
            }

            const url = new URL(editorUrl, window.location.href)

            if (document.documentElement.classList.contains('dark')) {
                url.searchParams.set('dark', '1')
            }

            this.origin = url.origin
            this.frame = document.createElement('iframe')
            this.frame.src = url.toString()
            this.frame.title = title
            this.frame.className = 'fi-flowpilot-frame'

            window.addEventListener('message', this.handleMessage)
            this.$refs.overlay.append(this.frame)
            document.body.classList.add('fi-flowpilot-open')
            this.isOpen = true
        },

        close() {
            window.removeEventListener('message', this.handleMessage)
            document.body.classList.remove('fi-flowpilot-open')
            this.frame?.remove()
            this.frame = null
            this.isOpen = false
        },

        clear() {
            this.state = null
        },

        send(message) {
            this.frame?.contentWindow.postMessage(JSON.stringify(message), this.origin)
        },

        handleMessage(event) {
            if (!this.frame || event.source !== this.frame.contentWindow) {
                return
            }

            let message

            try {
                message = JSON.parse(event.data)
            } catch {
                return
            }

            if (message.event === 'init') {
                this.send({ action: 'load', xml: this.hasDiagram ? this.state : '', title: fileName, autosave: 0 })

                return
            }

            if (message.event === 'save') {
                this.isExporting = true
                this.closesAfterExport = Boolean(message.exit)
                this.send({ action: 'export', format: 'xmlsvg', spinKey: 'saving' })

                return
            }

            if (message.event === 'export' && this.isExporting) {
                this.isExporting = false
                this.state = decodeDataUri(message.data)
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
