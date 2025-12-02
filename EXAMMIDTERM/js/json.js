(function () {
	"use strict";

	// Minimal, safe JSON helpers for browser usage
	var JSONUtils = {
		// Safely parse JSON; returns fallback (default null) on error
		safeParse: function (text, fallback) {
			if (fallback === undefined) fallback = null;
			if (typeof text !== "string") return fallback;
			try {
				return JSON.parse(text);
			} catch (e) {
				return fallback;
			}
		},

		// Safely stringify object; returns fallback (default null) on error
		safeStringify: function (value, space, fallback) {
			if (fallback === undefined) fallback = null;
			try {
				return JSON.stringify(value, null, space == null ? 0 : space);
			} catch (e) {
				return fallback;
			}
		},

		// If a value is a JSON-looking string, parse it, else return original
		parseIfJson: function (value, fallback) {
			if (fallback === undefined) fallback = value;
			if (typeof value !== "string") return value;
			var trimmed = value.trim();
			if (!trimmed) return fallback;
			var first = trimmed[0];
			var last = trimmed[trimmed.length - 1];
			var looksLikeObject = first === "{" && last === "}";
			var looksLikeArray = first === "[" && last === "]";
			if (!looksLikeObject && !looksLikeArray) return fallback;
			var parsed = JSONUtils.safeParse(trimmed, undefined);
			return parsed === undefined ? fallback : parsed;
		},

		// Get deep property via path string (e.g., "a.b[0].c")
		tryGet: function (object, path, defaultValue) {
			if (defaultValue === undefined) defaultValue = undefined;
			if (!object || !path) return defaultValue;
			var normalized = String(path)
				.replace(/\[(\d+)\]/g, ".$1")
				.replace(/\["([^\]]+)"\]/g, ".$1")
				.replace(/\['([^\]]+)'\]/g, ".$1");
			var segments = normalized.split(".");
			var cursor = object;
			for (var i = 0; i < segments.length; i++) {
				var key = segments[i];
				if (!key) continue;
				if (cursor != null && Object.prototype.hasOwnProperty.call(cursor, key)) {
					cursor = cursor[key];
				} else {
					return defaultValue;
				}
			}
			return cursor;
		},

		// localStorage helpers with JSON
		setJSON: function (key, value) {
			try {
				var serialized = JSONUtils.safeStringify(value);
				if (serialized == null) return false;
				window.localStorage.setItem(key, serialized);
				return true;
			} catch (e) {
				return false;
			}
		},

		getJSON: function (key, fallback) {
			if (fallback === undefined) fallback = null;
			try {
				var raw = window.localStorage.getItem(key);
				if (raw == null) return fallback;
				var parsed = JSONUtils.safeParse(raw, undefined);
				return parsed === undefined ? fallback : parsed;
			} catch (e) {
				return fallback;
			}
		},

		removeJSON: function (key) {
			try {
				window.localStorage.removeItem(key);
				return true;
			} catch (e) {
				return false;
			}
		}
	};

	// UMD-style export (very light): attach to window and support CommonJS if present
	if (typeof window !== "undefined") {
		window.JSONUtils = JSONUtils;
	}
	if (typeof module !== "undefined" && module.exports) {
		module.exports = JSONUtils;
	}
})();


