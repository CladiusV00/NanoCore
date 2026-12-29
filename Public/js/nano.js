/**
 * NanoCore JS - A minimal jQuery-like library using fetch
 * Usage: nano(selector).on('event', handler).request({url, method, data, success, error})
 */
(function (window, document) {
    /**
     * NanoCore constructor
     * @param {string|Element|NodeList} selector - CSS selector, DOM element, or NodeList
     * @returns {NanoCore} - NanoCore instance
     */
    function nano(selector) {
        return new NanoCore(selector);
    }

    /**
     * NanoCore class
     * @param {string|Element|NodeList} selector
     */
    function NanoCore(selector) {
        let elements = [];
        if (typeof selector === 'string') {
            elements = Array.from(document.querySelectorAll(selector));
        } else if (selector instanceof Element) {
            elements = [selector];
        } else if (selector instanceof NodeList) {
            elements = Array.from(selector);
        } else if (selector instanceof HTMLCollection) {
            elements = Array.from(selector);
        }

        // Store elements and length
        this.length = elements.length;
        for (let i = 0; i < this.length; i++) {
            this[i] = elements[i];
        }
    }

    /**
     * Iterate over elements
     * @param {Function} callback - Function(index, element)
     */
    NanoCore.prototype.each = function (callback) {
        for (let i = 0; i < this.length; i++) {
            callback.call(this[i], i, this[i]);
        }
        return this;
    };

    /**
     * Get or set HTML content
     * @param {string} [htmlString] - HTML string to set
     * @returns {string|NanoCore} - HTML string if getter, NanoCore instance if setter
     */
    NanoCore.prototype.html = function (htmlString) {
        if (htmlString === undefined) {
            return this.length > 0 ? this[0].innerHTML : '';
        }
        return this.each(function () {
            this.innerHTML = htmlString;
        });
    };

    /**
     * Update the HTML content of all selected elements
     * @param {string} content - HTML string to set
     * @returns {NanoCore} - NanoCore instance for chaining
     */
    NanoCore.prototype.update = function (content) {
        return this.html(content);
    };

    /**
     * Update an element by its id
     * @param {string} id - Element id without the # prefix
     * @param {string} content - HTML string to set
     * @returns {NanoCore} - NanoCore instance for chaining
     */
    nano.update = function (id, content) {
        return nano(document.getElementById(id)).update(content);
    };

    /**
     * Get or set value (for form elements)
     * @param {string} [value] - Value to set
     * @returns {string|NanoCore} - Value if getter, NanoCore instance if setter
     */
    NanoCore.prototype.val = function (value) {
        if (value === undefined) {
            return this.length > 0 ? this[0].value : '';
        }
        return this.each(function () {
            this.value = value;
        });
    };

    /**
     * Attach event listener
     * @param {string} event - Event type (e.g., 'click', 'submit')
     * @param {Function} handler - Event handler function
     * @returns {NanoCore} - NanoCore instance for chaining
     */
    NanoCore.prototype.on = function (event, handler) {
        return this.each(function () {
            this.addEventListener(event, handler);
        });
    };

    /**
     * Remove event listener
     * @param {string} event - Event type
     * @param {Function} handler - Event handler function
     * @returns {NanoCore} - NanoCore instance for chaining
     */
    NanoCore.prototype.off = function (event, handler) {
        return this.each(function () {
            this.removeEventListener(event, handler);
        });
    };

    /**
     * Submit form handler (prevents default and calls callback with form data)
     * @param {Function} callback - Function(formData) where formData is FormData object
     * @returns {NanoCore} - NanoCore instance for chaining
     */
    NanoCore.prototype.submit = function (callback) {
        return this.on('submit', function (e) {
            e.preventDefault();
            const form = this;
            const formData = new FormData(form);
            callback.call(form, formData);
        });
    };

    /**
     * Simple request using fetch
     * @param {Object} options - request options
     * @param {string} options.url - URL to request
     * @param {string} [options.method='GET'] - HTTP method
     * @param {Object|FormData|string} [options.data] - Data to send
     * @param {Function} [options.success] - Success callback function(response)
     * @param {Function} [options.error] - Error callback function(error)
     * @param {Object} [options.headers] - Additional headers
     * @returns {Promise} - Fetch promise
     */
    NanoCore.prototype.request = function (options) {
        const settings = Object.assign({
            method: 'GET',
            headers: {},
            data: null,
            success: null,
            error: null
        }, options);

        // Prepare body
        let body = null;
        if (settings.data !== null) {
            if (settings.data instanceof FormData) {
                body = settings.data;
            } else if (typeof settings.data === 'string') {
                body = settings.data;
                // If not already set, assume URL-encoded
                if (!settings.headers['Content-Type']) {
                    settings.headers['Content-Type'] = 'application/x-www-form-urlencoded';
                }
            } else {
                // Assume JSON object
                body = JSON.stringify(settings.data);
                if (!settings.headers['Content-Type']) {
                    settings.headers['Content-Type'] = 'application/json';
                }
            }
        }

        // Build query string for GET requests
        let url = settings.url;
        if (settings.method.toUpperCase() === 'GET' && settings.data !== null && !(settings.data instanceof FormData)) {
            const params = new URLSearchParams(typeof settings.data === 'string' ? settings.data : settings.data);
            url += (url.includes('?') ? '&' : '?') + params.toString();
        }

        return fetch(url, {
            method: settings.method,
            headers: settings.headers,
            body: body
        })
        .then(response => {
            // Parse the body before checking the status so validation JSON is available to callers.
            const contentType = response.headers.get('content-type') || '';
            const parsedBody = contentType.includes('application/json')
                ? response.json()
                : response.text();

            return parsedBody.then(data => {
                if (!response.ok) {
                    const message = data && data.message
                        ? data.message
                        : `HTTP ${response.status}: ${response.statusText}`;
                    const error = new Error(message);
                    error.status = response.status;
                    error.data = data;
                    throw error;
                }
                return data;
            });
        })
        .then(data => {
            if (settings.success) {
                settings.success.call(this, data);
            }
            return data;
        })
        .catch(error => {
            if (settings.error) {
                settings.error.call(this, error);
            }
            throw error;
        });
    };

    // Expose nano to window (and optionally as $)
    window.nano = window.$nano = nano;
})(window, document);