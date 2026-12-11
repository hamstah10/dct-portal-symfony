var Df = Object.defineProperty;
var Ff = (e, t, n) => t in e ? Df(e, t, { enumerable: !0, configurable: !0, writable: !0, value: n }) : e[t] = n;
var Ri = (e, t, n) => Ff(e, typeof t != "symbol" ? t + "" : t, n);
var Ru = { exports: {} }, xi = {}, Bu = { exports: {} }, K = {};
/**
 * @license React
 * react.production.min.js
 *
 * Copyright (c) Facebook, Inc. and its affiliates.
 *
 * This source code is licensed under the MIT license found in the
 * LICENSE file in the root directory of this source tree.
 */
var Yr = Symbol.for("react.element"), If = Symbol.for("react.portal"), Mf = Symbol.for("react.fragment"), Rf = Symbol.for("react.strict_mode"), Bf = Symbol.for("react.profiler"), $f = Symbol.for("react.provider"), Uf = Symbol.for("react.context"), Kf = Symbol.for("react.forward_ref"), Vf = Symbol.for("react.suspense"), Hf = Symbol.for("react.memo"), Qf = Symbol.for("react.lazy"), Sa = Symbol.iterator;
function bf(e) {
  return e === null || typeof e != "object" ? null : (e = Sa && e[Sa] || e["@@iterator"], typeof e == "function" ? e : null);
}
var $u = { isMounted: function() {
  return !1;
}, enqueueForceUpdate: function() {
}, enqueueReplaceState: function() {
}, enqueueSetState: function() {
} }, Uu = Object.assign, Ku = {};
function Yn(e, t, n) {
  this.props = e, this.context = t, this.refs = Ku, this.updater = n || $u;
}
Yn.prototype.isReactComponent = {};
Yn.prototype.setState = function(e, t) {
  if (typeof e != "object" && typeof e != "function" && e != null) throw Error("setState(...): takes an object of state variables to update or a function which returns an object of state variables.");
  this.updater.enqueueSetState(this, e, t, "setState");
};
Yn.prototype.forceUpdate = function(e) {
  this.updater.enqueueForceUpdate(this, e, "forceUpdate");
};
function Vu() {
}
Vu.prototype = Yn.prototype;
function cs(e, t, n) {
  this.props = e, this.context = t, this.refs = Ku, this.updater = n || $u;
}
var ds = cs.prototype = new Vu();
ds.constructor = cs;
Uu(ds, Yn.prototype);
ds.isPureReactComponent = !0;
var ja = Array.isArray, Hu = Object.prototype.hasOwnProperty, fs = { current: null }, Qu = { key: !0, ref: !0, __self: !0, __source: !0 };
function bu(e, t, n) {
  var r, l = {}, i = null, o = null;
  if (t != null) for (r in t.ref !== void 0 && (o = t.ref), t.key !== void 0 && (i = "" + t.key), t) Hu.call(t, r) && !Qu.hasOwnProperty(r) && (l[r] = t[r]);
  var a = arguments.length - 2;
  if (a === 1) l.children = n;
  else if (1 < a) {
    for (var u = Array(a), d = 0; d < a; d++) u[d] = arguments[d + 2];
    l.children = u;
  }
  if (e && e.defaultProps) for (r in a = e.defaultProps, a) l[r] === void 0 && (l[r] = a[r]);
  return { $$typeof: Yr, type: e, key: i, ref: o, props: l, _owner: fs.current };
}
function Gf(e, t) {
  return { $$typeof: Yr, type: e.type, key: t, ref: e.ref, props: e.props, _owner: e._owner };
}
function ps(e) {
  return typeof e == "object" && e !== null && e.$$typeof === Yr;
}
function Xf(e) {
  var t = { "=": "=0", ":": "=2" };
  return "$" + e.replace(/[=:]/g, function(n) {
    return t[n];
  });
}
var Ea = /\/+/g;
function Bi(e, t) {
  return typeof e == "object" && e !== null && e.key != null ? Xf("" + e.key) : t.toString(36);
}
function Dl(e, t, n, r, l) {
  var i = typeof e;
  (i === "undefined" || i === "boolean") && (e = null);
  var o = !1;
  if (e === null) o = !0;
  else switch (i) {
    case "string":
    case "number":
      o = !0;
      break;
    case "object":
      switch (e.$$typeof) {
        case Yr:
        case If:
          o = !0;
      }
  }
  if (o) return o = e, l = l(o), e = r === "" ? "." + Bi(o, 0) : r, ja(l) ? (n = "", e != null && (n = e.replace(Ea, "$&/") + "/"), Dl(l, t, n, "", function(d) {
    return d;
  })) : l != null && (ps(l) && (l = Gf(l, n + (!l.key || o && o.key === l.key ? "" : ("" + l.key).replace(Ea, "$&/") + "/") + e)), t.push(l)), 1;
  if (o = 0, r = r === "" ? "." : r + ":", ja(e)) for (var a = 0; a < e.length; a++) {
    i = e[a];
    var u = r + Bi(i, a);
    o += Dl(i, t, n, u, l);
  }
  else if (u = bf(e), typeof u == "function") for (e = u.call(e), a = 0; !(i = e.next()).done; ) i = i.value, u = r + Bi(i, a++), o += Dl(i, t, n, u, l);
  else if (i === "object") throw t = String(e), Error("Objects are not valid as a React child (found: " + (t === "[object Object]" ? "object with keys {" + Object.keys(e).join(", ") + "}" : t) + "). If you meant to render a collection of children, use an array instead.");
  return o;
}
function hl(e, t, n) {
  if (e == null) return e;
  var r = [], l = 0;
  return Dl(e, r, "", "", function(i) {
    return t.call(n, i, l++);
  }), r;
}
function Yf(e) {
  if (e._status === -1) {
    var t = e._result;
    t = t(), t.then(function(n) {
      (e._status === 0 || e._status === -1) && (e._status = 1, e._result = n);
    }, function(n) {
      (e._status === 0 || e._status === -1) && (e._status = 2, e._result = n);
    }), e._status === -1 && (e._status = 0, e._result = t);
  }
  if (e._status === 1) return e._result.default;
  throw e._result;
}
var ze = { current: null }, Fl = { transition: null }, Zf = { ReactCurrentDispatcher: ze, ReactCurrentBatchConfig: Fl, ReactCurrentOwner: fs };
function Gu() {
  throw Error("act(...) is not supported in production builds of React.");
}
K.Children = { map: hl, forEach: function(e, t, n) {
  hl(e, function() {
    t.apply(this, arguments);
  }, n);
}, count: function(e) {
  var t = 0;
  return hl(e, function() {
    t++;
  }), t;
}, toArray: function(e) {
  return hl(e, function(t) {
    return t;
  }) || [];
}, only: function(e) {
  if (!ps(e)) throw Error("React.Children.only expected to receive a single React element child.");
  return e;
} };
K.Component = Yn;
K.Fragment = Mf;
K.Profiler = Bf;
K.PureComponent = cs;
K.StrictMode = Rf;
K.Suspense = Vf;
K.__SECRET_INTERNALS_DO_NOT_USE_OR_YOU_WILL_BE_FIRED = Zf;
K.act = Gu;
K.cloneElement = function(e, t, n) {
  if (e == null) throw Error("React.cloneElement(...): The argument must be a React element, but you passed " + e + ".");
  var r = Uu({}, e.props), l = e.key, i = e.ref, o = e._owner;
  if (t != null) {
    if (t.ref !== void 0 && (i = t.ref, o = fs.current), t.key !== void 0 && (l = "" + t.key), e.type && e.type.defaultProps) var a = e.type.defaultProps;
    for (u in t) Hu.call(t, u) && !Qu.hasOwnProperty(u) && (r[u] = t[u] === void 0 && a !== void 0 ? a[u] : t[u]);
  }
  var u = arguments.length - 2;
  if (u === 1) r.children = n;
  else if (1 < u) {
    a = Array(u);
    for (var d = 0; d < u; d++) a[d] = arguments[d + 2];
    r.children = a;
  }
  return { $$typeof: Yr, type: e.type, key: l, ref: i, props: r, _owner: o };
};
K.createContext = function(e) {
  return e = { $$typeof: Uf, _currentValue: e, _currentValue2: e, _threadCount: 0, Provider: null, Consumer: null, _defaultValue: null, _globalName: null }, e.Provider = { $$typeof: $f, _context: e }, e.Consumer = e;
};
K.createElement = bu;
K.createFactory = function(e) {
  var t = bu.bind(null, e);
  return t.type = e, t;
};
K.createRef = function() {
  return { current: null };
};
K.forwardRef = function(e) {
  return { $$typeof: Kf, render: e };
};
K.isValidElement = ps;
K.lazy = function(e) {
  return { $$typeof: Qf, _payload: { _status: -1, _result: e }, _init: Yf };
};
K.memo = function(e, t) {
  return { $$typeof: Hf, type: e, compare: t === void 0 ? null : t };
};
K.startTransition = function(e) {
  var t = Fl.transition;
  Fl.transition = {};
  try {
    e();
  } finally {
    Fl.transition = t;
  }
};
K.unstable_act = Gu;
K.useCallback = function(e, t) {
  return ze.current.useCallback(e, t);
};
K.useContext = function(e) {
  return ze.current.useContext(e);
};
K.useDebugValue = function() {
};
K.useDeferredValue = function(e) {
  return ze.current.useDeferredValue(e);
};
K.useEffect = function(e, t) {
  return ze.current.useEffect(e, t);
};
K.useId = function() {
  return ze.current.useId();
};
K.useImperativeHandle = function(e, t, n) {
  return ze.current.useImperativeHandle(e, t, n);
};
K.useInsertionEffect = function(e, t) {
  return ze.current.useInsertionEffect(e, t);
};
K.useLayoutEffect = function(e, t) {
  return ze.current.useLayoutEffect(e, t);
};
K.useMemo = function(e, t) {
  return ze.current.useMemo(e, t);
};
K.useReducer = function(e, t, n) {
  return ze.current.useReducer(e, t, n);
};
K.useRef = function(e) {
  return ze.current.useRef(e);
};
K.useState = function(e) {
  return ze.current.useState(e);
};
K.useSyncExternalStore = function(e, t, n) {
  return ze.current.useSyncExternalStore(e, t, n);
};
K.useTransition = function() {
  return ze.current.useTransition();
};
K.version = "18.3.1";
Bu.exports = K;
var C = Bu.exports;
/**
 * @license React
 * react-jsx-runtime.production.min.js
 *
 * Copyright (c) Facebook, Inc. and its affiliates.
 *
 * This source code is licensed under the MIT license found in the
 * LICENSE file in the root directory of this source tree.
 */
var Jf = C, qf = Symbol.for("react.element"), ep = Symbol.for("react.fragment"), tp = Object.prototype.hasOwnProperty, np = Jf.__SECRET_INTERNALS_DO_NOT_USE_OR_YOU_WILL_BE_FIRED.ReactCurrentOwner, rp = { key: !0, ref: !0, __self: !0, __source: !0 };
function Xu(e, t, n) {
  var r, l = {}, i = null, o = null;
  n !== void 0 && (i = "" + n), t.key !== void 0 && (i = "" + t.key), t.ref !== void 0 && (o = t.ref);
  for (r in t) tp.call(t, r) && !rp.hasOwnProperty(r) && (l[r] = t[r]);
  if (e && e.defaultProps) for (r in t = e.defaultProps, t) l[r] === void 0 && (l[r] = t[r]);
  return { $$typeof: qf, type: e, key: i, ref: o, props: l, _owner: np.current };
}
xi.Fragment = ep;
xi.jsx = Xu;
xi.jsxs = Xu;
Ru.exports = xi;
var s = Ru.exports, Yu = { exports: {} }, $e = {}, Zu = { exports: {} }, Ju = {};
/**
 * @license React
 * scheduler.production.min.js
 *
 * Copyright (c) Facebook, Inc. and its affiliates.
 *
 * This source code is licensed under the MIT license found in the
 * LICENSE file in the root directory of this source tree.
 */
(function(e) {
  function t(z, M) {
    var B = z.length;
    z.push(M);
    e: for (; 0 < B; ) {
      var b = B - 1 >>> 1, ne = z[b];
      if (0 < l(ne, M)) z[b] = M, z[B] = ne, B = b;
      else break e;
    }
  }
  function n(z) {
    return z.length === 0 ? null : z[0];
  }
  function r(z) {
    if (z.length === 0) return null;
    var M = z[0], B = z.pop();
    if (B !== M) {
      z[0] = B;
      e: for (var b = 0, ne = z.length, Jt = ne >>> 1; b < Jt; ) {
        var dt = 2 * (b + 1) - 1, tr = z[dt], it = dt + 1, Ke = z[it];
        if (0 > l(tr, B)) it < ne && 0 > l(Ke, tr) ? (z[b] = Ke, z[it] = B, b = it) : (z[b] = tr, z[dt] = B, b = dt);
        else if (it < ne && 0 > l(Ke, B)) z[b] = Ke, z[it] = B, b = it;
        else break e;
      }
    }
    return M;
  }
  function l(z, M) {
    var B = z.sortIndex - M.sortIndex;
    return B !== 0 ? B : z.id - M.id;
  }
  if (typeof performance == "object" && typeof performance.now == "function") {
    var i = performance;
    e.unstable_now = function() {
      return i.now();
    };
  } else {
    var o = Date, a = o.now();
    e.unstable_now = function() {
      return o.now() - a;
    };
  }
  var u = [], d = [], v = 1, h = null, g = 3, x = !1, j = !1, N = !1, H = typeof setTimeout == "function" ? setTimeout : null, p = typeof clearTimeout == "function" ? clearTimeout : null, c = typeof setImmediate < "u" ? setImmediate : null;
  typeof navigator < "u" && navigator.scheduling !== void 0 && navigator.scheduling.isInputPending !== void 0 && navigator.scheduling.isInputPending.bind(navigator.scheduling);
  function m(z) {
    for (var M = n(d); M !== null; ) {
      if (M.callback === null) r(d);
      else if (M.startTime <= z) r(d), M.sortIndex = M.expirationTime, t(u, M);
      else break;
      M = n(d);
    }
  }
  function _(z) {
    if (N = !1, m(z), !j) if (n(u) !== null) j = !0, gn(E);
    else {
      var M = n(d);
      M !== null && er(_, M.startTime - z);
    }
  }
  function E(z, M) {
    j = !1, N && (N = !1, p(F), F = -1), x = !0;
    var B = g;
    try {
      for (m(M), h = n(u); h !== null && (!(h.expirationTime > M) || z && !ve()); ) {
        var b = h.callback;
        if (typeof b == "function") {
          h.callback = null, g = h.priorityLevel;
          var ne = b(h.expirationTime <= M);
          M = e.unstable_now(), typeof ne == "function" ? h.callback = ne : h === n(u) && r(u), m(M);
        } else r(u);
        h = n(u);
      }
      if (h !== null) var Jt = !0;
      else {
        var dt = n(d);
        dt !== null && er(_, dt.startTime - M), Jt = !1;
      }
      return Jt;
    } finally {
      h = null, g = B, x = !1;
    }
  }
  var A = !1, W = null, F = -1, U = 5, $ = -1;
  function ve() {
    return !(e.unstable_now() - $ < U);
  }
  function jt() {
    if (W !== null) {
      var z = e.unstable_now();
      $ = z;
      var M = !0;
      try {
        M = W(!0, z);
      } finally {
        M ? Zt() : (A = !1, W = null);
      }
    } else A = !1;
  }
  var Zt;
  if (typeof c == "function") Zt = function() {
    c(jt);
  };
  else if (typeof MessageChannel < "u") {
    var qn = new MessageChannel(), Fi = qn.port2;
    qn.port1.onmessage = jt, Zt = function() {
      Fi.postMessage(null);
    };
  } else Zt = function() {
    H(jt, 0);
  };
  function gn(z) {
    W = z, A || (A = !0, Zt());
  }
  function er(z, M) {
    F = H(function() {
      z(e.unstable_now());
    }, M);
  }
  e.unstable_IdlePriority = 5, e.unstable_ImmediatePriority = 1, e.unstable_LowPriority = 4, e.unstable_NormalPriority = 3, e.unstable_Profiling = null, e.unstable_UserBlockingPriority = 2, e.unstable_cancelCallback = function(z) {
    z.callback = null;
  }, e.unstable_continueExecution = function() {
    j || x || (j = !0, gn(E));
  }, e.unstable_forceFrameRate = function(z) {
    0 > z || 125 < z ? console.error("forceFrameRate takes a positive int between 0 and 125, forcing frame rates higher than 125 fps is not supported") : U = 0 < z ? Math.floor(1e3 / z) : 5;
  }, e.unstable_getCurrentPriorityLevel = function() {
    return g;
  }, e.unstable_getFirstCallbackNode = function() {
    return n(u);
  }, e.unstable_next = function(z) {
    switch (g) {
      case 1:
      case 2:
      case 3:
        var M = 3;
        break;
      default:
        M = g;
    }
    var B = g;
    g = M;
    try {
      return z();
    } finally {
      g = B;
    }
  }, e.unstable_pauseExecution = function() {
  }, e.unstable_requestPaint = function() {
  }, e.unstable_runWithPriority = function(z, M) {
    switch (z) {
      case 1:
      case 2:
      case 3:
      case 4:
      case 5:
        break;
      default:
        z = 3;
    }
    var B = g;
    g = z;
    try {
      return M();
    } finally {
      g = B;
    }
  }, e.unstable_scheduleCallback = function(z, M, B) {
    var b = e.unstable_now();
    switch (typeof B == "object" && B !== null ? (B = B.delay, B = typeof B == "number" && 0 < B ? b + B : b) : B = b, z) {
      case 1:
        var ne = -1;
        break;
      case 2:
        ne = 250;
        break;
      case 5:
        ne = 1073741823;
        break;
      case 4:
        ne = 1e4;
        break;
      default:
        ne = 5e3;
    }
    return ne = B + ne, z = { id: v++, callback: M, priorityLevel: z, startTime: B, expirationTime: ne, sortIndex: -1 }, B > b ? (z.sortIndex = B, t(d, z), n(u) === null && z === n(d) && (N ? (p(F), F = -1) : N = !0, er(_, B - b))) : (z.sortIndex = ne, t(u, z), j || x || (j = !0, gn(E))), z;
  }, e.unstable_shouldYield = ve, e.unstable_wrapCallback = function(z) {
    var M = g;
    return function() {
      var B = g;
      g = M;
      try {
        return z.apply(this, arguments);
      } finally {
        g = B;
      }
    };
  };
})(Ju);
Zu.exports = Ju;
var lp = Zu.exports;
/**
 * @license React
 * react-dom.production.min.js
 *
 * Copyright (c) Facebook, Inc. and its affiliates.
 *
 * This source code is licensed under the MIT license found in the
 * LICENSE file in the root directory of this source tree.
 */
var ip = C, Be = lp;
function S(e) {
  for (var t = "https://reactjs.org/docs/error-decoder.html?invariant=" + e, n = 1; n < arguments.length; n++) t += "&args[]=" + encodeURIComponent(arguments[n]);
  return "Minified React error #" + e + "; visit " + t + " for the full message or use the non-minified dev environment for full errors and additional helpful warnings.";
}
var qu = /* @__PURE__ */ new Set(), Lr = {};
function mn(e, t) {
  $n(e, t), $n(e + "Capture", t);
}
function $n(e, t) {
  for (Lr[e] = t, e = 0; e < t.length; e++) qu.add(t[e]);
}
var xt = !(typeof window > "u" || typeof window.document > "u" || typeof window.document.createElement > "u"), vo = Object.prototype.hasOwnProperty, op = /^[:A-Z_a-z\u00C0-\u00D6\u00D8-\u00F6\u00F8-\u02FF\u0370-\u037D\u037F-\u1FFF\u200C-\u200D\u2070-\u218F\u2C00-\u2FEF\u3001-\uD7FF\uF900-\uFDCF\uFDF0-\uFFFD][:A-Z_a-z\u00C0-\u00D6\u00D8-\u00F6\u00F8-\u02FF\u0370-\u037D\u037F-\u1FFF\u200C-\u200D\u2070-\u218F\u2C00-\u2FEF\u3001-\uD7FF\uF900-\uFDCF\uFDF0-\uFFFD\-.0-9\u00B7\u0300-\u036F\u203F-\u2040]*$/, Ta = {}, Na = {};
function sp(e) {
  return vo.call(Na, e) ? !0 : vo.call(Ta, e) ? !1 : op.test(e) ? Na[e] = !0 : (Ta[e] = !0, !1);
}
function ap(e, t, n, r) {
  if (n !== null && n.type === 0) return !1;
  switch (typeof t) {
    case "function":
    case "symbol":
      return !0;
    case "boolean":
      return r ? !1 : n !== null ? !n.acceptsBooleans : (e = e.toLowerCase().slice(0, 5), e !== "data-" && e !== "aria-");
    default:
      return !1;
  }
}
function up(e, t, n, r) {
  if (t === null || typeof t > "u" || ap(e, t, n, r)) return !0;
  if (r) return !1;
  if (n !== null) switch (n.type) {
    case 3:
      return !t;
    case 4:
      return t === !1;
    case 5:
      return isNaN(t);
    case 6:
      return isNaN(t) || 1 > t;
  }
  return !1;
}
function Ce(e, t, n, r, l, i, o) {
  this.acceptsBooleans = t === 2 || t === 3 || t === 4, this.attributeName = r, this.attributeNamespace = l, this.mustUseProperty = n, this.propertyName = e, this.type = t, this.sanitizeURL = i, this.removeEmptyString = o;
}
var ke = {};
"children dangerouslySetInnerHTML defaultValue defaultChecked innerHTML suppressContentEditableWarning suppressHydrationWarning style".split(" ").forEach(function(e) {
  ke[e] = new Ce(e, 0, !1, e, null, !1, !1);
});
[["acceptCharset", "accept-charset"], ["className", "class"], ["htmlFor", "for"], ["httpEquiv", "http-equiv"]].forEach(function(e) {
  var t = e[0];
  ke[t] = new Ce(t, 1, !1, e[1], null, !1, !1);
});
["contentEditable", "draggable", "spellCheck", "value"].forEach(function(e) {
  ke[e] = new Ce(e, 2, !1, e.toLowerCase(), null, !1, !1);
});
["autoReverse", "externalResourcesRequired", "focusable", "preserveAlpha"].forEach(function(e) {
  ke[e] = new Ce(e, 2, !1, e, null, !1, !1);
});
"allowFullScreen async autoFocus autoPlay controls default defer disabled disablePictureInPicture disableRemotePlayback formNoValidate hidden loop noModule noValidate open playsInline readOnly required reversed scoped seamless itemScope".split(" ").forEach(function(e) {
  ke[e] = new Ce(e, 3, !1, e.toLowerCase(), null, !1, !1);
});
["checked", "multiple", "muted", "selected"].forEach(function(e) {
  ke[e] = new Ce(e, 3, !0, e, null, !1, !1);
});
["capture", "download"].forEach(function(e) {
  ke[e] = new Ce(e, 4, !1, e, null, !1, !1);
});
["cols", "rows", "size", "span"].forEach(function(e) {
  ke[e] = new Ce(e, 6, !1, e, null, !1, !1);
});
["rowSpan", "start"].forEach(function(e) {
  ke[e] = new Ce(e, 5, !1, e.toLowerCase(), null, !1, !1);
});
var ms = /[\-:]([a-z])/g;
function hs(e) {
  return e[1].toUpperCase();
}
"accent-height alignment-baseline arabic-form baseline-shift cap-height clip-path clip-rule color-interpolation color-interpolation-filters color-profile color-rendering dominant-baseline enable-background fill-opacity fill-rule flood-color flood-opacity font-family font-size font-size-adjust font-stretch font-style font-variant font-weight glyph-name glyph-orientation-horizontal glyph-orientation-vertical horiz-adv-x horiz-origin-x image-rendering letter-spacing lighting-color marker-end marker-mid marker-start overline-position overline-thickness paint-order panose-1 pointer-events rendering-intent shape-rendering stop-color stop-opacity strikethrough-position strikethrough-thickness stroke-dasharray stroke-dashoffset stroke-linecap stroke-linejoin stroke-miterlimit stroke-opacity stroke-width text-anchor text-decoration text-rendering underline-position underline-thickness unicode-bidi unicode-range units-per-em v-alphabetic v-hanging v-ideographic v-mathematical vector-effect vert-adv-y vert-origin-x vert-origin-y word-spacing writing-mode xmlns:xlink x-height".split(" ").forEach(function(e) {
  var t = e.replace(
    ms,
    hs
  );
  ke[t] = new Ce(t, 1, !1, e, null, !1, !1);
});
"xlink:actuate xlink:arcrole xlink:role xlink:show xlink:title xlink:type".split(" ").forEach(function(e) {
  var t = e.replace(ms, hs);
  ke[t] = new Ce(t, 1, !1, e, "http://www.w3.org/1999/xlink", !1, !1);
});
["xml:base", "xml:lang", "xml:space"].forEach(function(e) {
  var t = e.replace(ms, hs);
  ke[t] = new Ce(t, 1, !1, e, "http://www.w3.org/XML/1998/namespace", !1, !1);
});
["tabIndex", "crossOrigin"].forEach(function(e) {
  ke[e] = new Ce(e, 1, !1, e.toLowerCase(), null, !1, !1);
});
ke.xlinkHref = new Ce("xlinkHref", 1, !1, "xlink:href", "http://www.w3.org/1999/xlink", !0, !1);
["src", "href", "action", "formAction"].forEach(function(e) {
  ke[e] = new Ce(e, 1, !1, e.toLowerCase(), null, !0, !0);
});
function gs(e, t, n, r) {
  var l = ke.hasOwnProperty(t) ? ke[t] : null;
  (l !== null ? l.type !== 0 : r || !(2 < t.length) || t[0] !== "o" && t[0] !== "O" || t[1] !== "n" && t[1] !== "N") && (up(t, n, l, r) && (n = null), r || l === null ? sp(t) && (n === null ? e.removeAttribute(t) : e.setAttribute(t, "" + n)) : l.mustUseProperty ? e[l.propertyName] = n === null ? l.type === 3 ? !1 : "" : n : (t = l.attributeName, r = l.attributeNamespace, n === null ? e.removeAttribute(t) : (l = l.type, n = l === 3 || l === 4 && n === !0 ? "" : "" + n, r ? e.setAttributeNS(r, t, n) : e.setAttribute(t, n))));
}
var St = ip.__SECRET_INTERNALS_DO_NOT_USE_OR_YOU_WILL_BE_FIRED, gl = Symbol.for("react.element"), Sn = Symbol.for("react.portal"), jn = Symbol.for("react.fragment"), vs = Symbol.for("react.strict_mode"), yo = Symbol.for("react.profiler"), ec = Symbol.for("react.provider"), tc = Symbol.for("react.context"), ys = Symbol.for("react.forward_ref"), xo = Symbol.for("react.suspense"), ko = Symbol.for("react.suspense_list"), xs = Symbol.for("react.memo"), Lt = Symbol.for("react.lazy"), nc = Symbol.for("react.offscreen"), za = Symbol.iterator;
function sr(e) {
  return e === null || typeof e != "object" ? null : (e = za && e[za] || e["@@iterator"], typeof e == "function" ? e : null);
}
var se = Object.assign, $i;
function vr(e) {
  if ($i === void 0) try {
    throw Error();
  } catch (n) {
    var t = n.stack.trim().match(/\n( *(at )?)/);
    $i = t && t[1] || "";
  }
  return `
` + $i + e;
}
var Ui = !1;
function Ki(e, t) {
  if (!e || Ui) return "";
  Ui = !0;
  var n = Error.prepareStackTrace;
  Error.prepareStackTrace = void 0;
  try {
    if (t) if (t = function() {
      throw Error();
    }, Object.defineProperty(t.prototype, "props", { set: function() {
      throw Error();
    } }), typeof Reflect == "object" && Reflect.construct) {
      try {
        Reflect.construct(t, []);
      } catch (d) {
        var r = d;
      }
      Reflect.construct(e, [], t);
    } else {
      try {
        t.call();
      } catch (d) {
        r = d;
      }
      e.call(t.prototype);
    }
    else {
      try {
        throw Error();
      } catch (d) {
        r = d;
      }
      e();
    }
  } catch (d) {
    if (d && r && typeof d.stack == "string") {
      for (var l = d.stack.split(`
`), i = r.stack.split(`
`), o = l.length - 1, a = i.length - 1; 1 <= o && 0 <= a && l[o] !== i[a]; ) a--;
      for (; 1 <= o && 0 <= a; o--, a--) if (l[o] !== i[a]) {
        if (o !== 1 || a !== 1)
          do
            if (o--, a--, 0 > a || l[o] !== i[a]) {
              var u = `
` + l[o].replace(" at new ", " at ");
              return e.displayName && u.includes("<anonymous>") && (u = u.replace("<anonymous>", e.displayName)), u;
            }
          while (1 <= o && 0 <= a);
        break;
      }
    }
  } finally {
    Ui = !1, Error.prepareStackTrace = n;
  }
  return (e = e ? e.displayName || e.name : "") ? vr(e) : "";
}
function cp(e) {
  switch (e.tag) {
    case 5:
      return vr(e.type);
    case 16:
      return vr("Lazy");
    case 13:
      return vr("Suspense");
    case 19:
      return vr("SuspenseList");
    case 0:
    case 2:
    case 15:
      return e = Ki(e.type, !1), e;
    case 11:
      return e = Ki(e.type.render, !1), e;
    case 1:
      return e = Ki(e.type, !0), e;
    default:
      return "";
  }
}
function wo(e) {
  if (e == null) return null;
  if (typeof e == "function") return e.displayName || e.name || null;
  if (typeof e == "string") return e;
  switch (e) {
    case jn:
      return "Fragment";
    case Sn:
      return "Portal";
    case yo:
      return "Profiler";
    case vs:
      return "StrictMode";
    case xo:
      return "Suspense";
    case ko:
      return "SuspenseList";
  }
  if (typeof e == "object") switch (e.$$typeof) {
    case tc:
      return (e.displayName || "Context") + ".Consumer";
    case ec:
      return (e._context.displayName || "Context") + ".Provider";
    case ys:
      var t = e.render;
      return e = e.displayName, e || (e = t.displayName || t.name || "", e = e !== "" ? "ForwardRef(" + e + ")" : "ForwardRef"), e;
    case xs:
      return t = e.displayName || null, t !== null ? t : wo(e.type) || "Memo";
    case Lt:
      t = e._payload, e = e._init;
      try {
        return wo(e(t));
      } catch {
      }
  }
  return null;
}
function dp(e) {
  var t = e.type;
  switch (e.tag) {
    case 24:
      return "Cache";
    case 9:
      return (t.displayName || "Context") + ".Consumer";
    case 10:
      return (t._context.displayName || "Context") + ".Provider";
    case 18:
      return "DehydratedFragment";
    case 11:
      return e = t.render, e = e.displayName || e.name || "", t.displayName || (e !== "" ? "ForwardRef(" + e + ")" : "ForwardRef");
    case 7:
      return "Fragment";
    case 5:
      return t;
    case 4:
      return "Portal";
    case 3:
      return "Root";
    case 6:
      return "Text";
    case 16:
      return wo(t);
    case 8:
      return t === vs ? "StrictMode" : "Mode";
    case 22:
      return "Offscreen";
    case 12:
      return "Profiler";
    case 21:
      return "Scope";
    case 13:
      return "Suspense";
    case 19:
      return "SuspenseList";
    case 25:
      return "TracingMarker";
    case 1:
    case 0:
    case 17:
    case 2:
    case 14:
    case 15:
      if (typeof t == "function") return t.displayName || t.name || null;
      if (typeof t == "string") return t;
  }
  return null;
}
function Qt(e) {
  switch (typeof e) {
    case "boolean":
    case "number":
    case "string":
    case "undefined":
      return e;
    case "object":
      return e;
    default:
      return "";
  }
}
function rc(e) {
  var t = e.type;
  return (e = e.nodeName) && e.toLowerCase() === "input" && (t === "checkbox" || t === "radio");
}
function fp(e) {
  var t = rc(e) ? "checked" : "value", n = Object.getOwnPropertyDescriptor(e.constructor.prototype, t), r = "" + e[t];
  if (!e.hasOwnProperty(t) && typeof n < "u" && typeof n.get == "function" && typeof n.set == "function") {
    var l = n.get, i = n.set;
    return Object.defineProperty(e, t, { configurable: !0, get: function() {
      return l.call(this);
    }, set: function(o) {
      r = "" + o, i.call(this, o);
    } }), Object.defineProperty(e, t, { enumerable: n.enumerable }), { getValue: function() {
      return r;
    }, setValue: function(o) {
      r = "" + o;
    }, stopTracking: function() {
      e._valueTracker = null, delete e[t];
    } };
  }
}
function vl(e) {
  e._valueTracker || (e._valueTracker = fp(e));
}
function lc(e) {
  if (!e) return !1;
  var t = e._valueTracker;
  if (!t) return !0;
  var n = t.getValue(), r = "";
  return e && (r = rc(e) ? e.checked ? "true" : "false" : e.value), e = r, e !== n ? (t.setValue(e), !0) : !1;
}
function Xl(e) {
  if (e = e || (typeof document < "u" ? document : void 0), typeof e > "u") return null;
  try {
    return e.activeElement || e.body;
  } catch {
    return e.body;
  }
}
function _o(e, t) {
  var n = t.checked;
  return se({}, t, { defaultChecked: void 0, defaultValue: void 0, value: void 0, checked: n ?? e._wrapperState.initialChecked });
}
function Ca(e, t) {
  var n = t.defaultValue == null ? "" : t.defaultValue, r = t.checked != null ? t.checked : t.defaultChecked;
  n = Qt(t.value != null ? t.value : n), e._wrapperState = { initialChecked: r, initialValue: n, controlled: t.type === "checkbox" || t.type === "radio" ? t.checked != null : t.value != null };
}
function ic(e, t) {
  t = t.checked, t != null && gs(e, "checked", t, !1);
}
function So(e, t) {
  ic(e, t);
  var n = Qt(t.value), r = t.type;
  if (n != null) r === "number" ? (n === 0 && e.value === "" || e.value != n) && (e.value = "" + n) : e.value !== "" + n && (e.value = "" + n);
  else if (r === "submit" || r === "reset") {
    e.removeAttribute("value");
    return;
  }
  t.hasOwnProperty("value") ? jo(e, t.type, n) : t.hasOwnProperty("defaultValue") && jo(e, t.type, Qt(t.defaultValue)), t.checked == null && t.defaultChecked != null && (e.defaultChecked = !!t.defaultChecked);
}
function Pa(e, t, n) {
  if (t.hasOwnProperty("value") || t.hasOwnProperty("defaultValue")) {
    var r = t.type;
    if (!(r !== "submit" && r !== "reset" || t.value !== void 0 && t.value !== null)) return;
    t = "" + e._wrapperState.initialValue, n || t === e.value || (e.value = t), e.defaultValue = t;
  }
  n = e.name, n !== "" && (e.name = ""), e.defaultChecked = !!e._wrapperState.initialChecked, n !== "" && (e.name = n);
}
function jo(e, t, n) {
  (t !== "number" || Xl(e.ownerDocument) !== e) && (n == null ? e.defaultValue = "" + e._wrapperState.initialValue : e.defaultValue !== "" + n && (e.defaultValue = "" + n));
}
var yr = Array.isArray;
function Dn(e, t, n, r) {
  if (e = e.options, t) {
    t = {};
    for (var l = 0; l < n.length; l++) t["$" + n[l]] = !0;
    for (n = 0; n < e.length; n++) l = t.hasOwnProperty("$" + e[n].value), e[n].selected !== l && (e[n].selected = l), l && r && (e[n].defaultSelected = !0);
  } else {
    for (n = "" + Qt(n), t = null, l = 0; l < e.length; l++) {
      if (e[l].value === n) {
        e[l].selected = !0, r && (e[l].defaultSelected = !0);
        return;
      }
      t !== null || e[l].disabled || (t = e[l]);
    }
    t !== null && (t.selected = !0);
  }
}
function Eo(e, t) {
  if (t.dangerouslySetInnerHTML != null) throw Error(S(91));
  return se({}, t, { value: void 0, defaultValue: void 0, children: "" + e._wrapperState.initialValue });
}
function Aa(e, t) {
  var n = t.value;
  if (n == null) {
    if (n = t.children, t = t.defaultValue, n != null) {
      if (t != null) throw Error(S(92));
      if (yr(n)) {
        if (1 < n.length) throw Error(S(93));
        n = n[0];
      }
      t = n;
    }
    t == null && (t = ""), n = t;
  }
  e._wrapperState = { initialValue: Qt(n) };
}
function oc(e, t) {
  var n = Qt(t.value), r = Qt(t.defaultValue);
  n != null && (n = "" + n, n !== e.value && (e.value = n), t.defaultValue == null && e.defaultValue !== n && (e.defaultValue = n)), r != null && (e.defaultValue = "" + r);
}
function La(e) {
  var t = e.textContent;
  t === e._wrapperState.initialValue && t !== "" && t !== null && (e.value = t);
}
function sc(e) {
  switch (e) {
    case "svg":
      return "http://www.w3.org/2000/svg";
    case "math":
      return "http://www.w3.org/1998/Math/MathML";
    default:
      return "http://www.w3.org/1999/xhtml";
  }
}
function To(e, t) {
  return e == null || e === "http://www.w3.org/1999/xhtml" ? sc(t) : e === "http://www.w3.org/2000/svg" && t === "foreignObject" ? "http://www.w3.org/1999/xhtml" : e;
}
var yl, ac = function(e) {
  return typeof MSApp < "u" && MSApp.execUnsafeLocalFunction ? function(t, n, r, l) {
    MSApp.execUnsafeLocalFunction(function() {
      return e(t, n, r, l);
    });
  } : e;
}(function(e, t) {
  if (e.namespaceURI !== "http://www.w3.org/2000/svg" || "innerHTML" in e) e.innerHTML = t;
  else {
    for (yl = yl || document.createElement("div"), yl.innerHTML = "<svg>" + t.valueOf().toString() + "</svg>", t = yl.firstChild; e.firstChild; ) e.removeChild(e.firstChild);
    for (; t.firstChild; ) e.appendChild(t.firstChild);
  }
});
function Wr(e, t) {
  if (t) {
    var n = e.firstChild;
    if (n && n === e.lastChild && n.nodeType === 3) {
      n.nodeValue = t;
      return;
    }
  }
  e.textContent = t;
}
var _r = {
  animationIterationCount: !0,
  aspectRatio: !0,
  borderImageOutset: !0,
  borderImageSlice: !0,
  borderImageWidth: !0,
  boxFlex: !0,
  boxFlexGroup: !0,
  boxOrdinalGroup: !0,
  columnCount: !0,
  columns: !0,
  flex: !0,
  flexGrow: !0,
  flexPositive: !0,
  flexShrink: !0,
  flexNegative: !0,
  flexOrder: !0,
  gridArea: !0,
  gridRow: !0,
  gridRowEnd: !0,
  gridRowSpan: !0,
  gridRowStart: !0,
  gridColumn: !0,
  gridColumnEnd: !0,
  gridColumnSpan: !0,
  gridColumnStart: !0,
  fontWeight: !0,
  lineClamp: !0,
  lineHeight: !0,
  opacity: !0,
  order: !0,
  orphans: !0,
  tabSize: !0,
  widows: !0,
  zIndex: !0,
  zoom: !0,
  fillOpacity: !0,
  floodOpacity: !0,
  stopOpacity: !0,
  strokeDasharray: !0,
  strokeDashoffset: !0,
  strokeMiterlimit: !0,
  strokeOpacity: !0,
  strokeWidth: !0
}, pp = ["Webkit", "ms", "Moz", "O"];
Object.keys(_r).forEach(function(e) {
  pp.forEach(function(t) {
    t = t + e.charAt(0).toUpperCase() + e.substring(1), _r[t] = _r[e];
  });
});
function uc(e, t, n) {
  return t == null || typeof t == "boolean" || t === "" ? "" : n || typeof t != "number" || t === 0 || _r.hasOwnProperty(e) && _r[e] ? ("" + t).trim() : t + "px";
}
function cc(e, t) {
  e = e.style;
  for (var n in t) if (t.hasOwnProperty(n)) {
    var r = n.indexOf("--") === 0, l = uc(n, t[n], r);
    n === "float" && (n = "cssFloat"), r ? e.setProperty(n, l) : e[n] = l;
  }
}
var mp = se({ menuitem: !0 }, { area: !0, base: !0, br: !0, col: !0, embed: !0, hr: !0, img: !0, input: !0, keygen: !0, link: !0, meta: !0, param: !0, source: !0, track: !0, wbr: !0 });
function No(e, t) {
  if (t) {
    if (mp[e] && (t.children != null || t.dangerouslySetInnerHTML != null)) throw Error(S(137, e));
    if (t.dangerouslySetInnerHTML != null) {
      if (t.children != null) throw Error(S(60));
      if (typeof t.dangerouslySetInnerHTML != "object" || !("__html" in t.dangerouslySetInnerHTML)) throw Error(S(61));
    }
    if (t.style != null && typeof t.style != "object") throw Error(S(62));
  }
}
function zo(e, t) {
  if (e.indexOf("-") === -1) return typeof t.is == "string";
  switch (e) {
    case "annotation-xml":
    case "color-profile":
    case "font-face":
    case "font-face-src":
    case "font-face-uri":
    case "font-face-format":
    case "font-face-name":
    case "missing-glyph":
      return !1;
    default:
      return !0;
  }
}
var Co = null;
function ks(e) {
  return e = e.target || e.srcElement || window, e.correspondingUseElement && (e = e.correspondingUseElement), e.nodeType === 3 ? e.parentNode : e;
}
var Po = null, Fn = null, In = null;
function Wa(e) {
  if (e = qr(e)) {
    if (typeof Po != "function") throw Error(S(280));
    var t = e.stateNode;
    t && (t = ji(t), Po(e.stateNode, e.type, t));
  }
}
function dc(e) {
  Fn ? In ? In.push(e) : In = [e] : Fn = e;
}
function fc() {
  if (Fn) {
    var e = Fn, t = In;
    if (In = Fn = null, Wa(e), t) for (e = 0; e < t.length; e++) Wa(t[e]);
  }
}
function pc(e, t) {
  return e(t);
}
function mc() {
}
var Vi = !1;
function hc(e, t, n) {
  if (Vi) return e(t, n);
  Vi = !0;
  try {
    return pc(e, t, n);
  } finally {
    Vi = !1, (Fn !== null || In !== null) && (mc(), fc());
  }
}
function Or(e, t) {
  var n = e.stateNode;
  if (n === null) return null;
  var r = ji(n);
  if (r === null) return null;
  n = r[t];
  e: switch (t) {
    case "onClick":
    case "onClickCapture":
    case "onDoubleClick":
    case "onDoubleClickCapture":
    case "onMouseDown":
    case "onMouseDownCapture":
    case "onMouseMove":
    case "onMouseMoveCapture":
    case "onMouseUp":
    case "onMouseUpCapture":
    case "onMouseEnter":
      (r = !r.disabled) || (e = e.type, r = !(e === "button" || e === "input" || e === "select" || e === "textarea")), e = !r;
      break e;
    default:
      e = !1;
  }
  if (e) return null;
  if (n && typeof n != "function") throw Error(S(231, t, typeof n));
  return n;
}
var Ao = !1;
if (xt) try {
  var ar = {};
  Object.defineProperty(ar, "passive", { get: function() {
    Ao = !0;
  } }), window.addEventListener("test", ar, ar), window.removeEventListener("test", ar, ar);
} catch {
  Ao = !1;
}
function hp(e, t, n, r, l, i, o, a, u) {
  var d = Array.prototype.slice.call(arguments, 3);
  try {
    t.apply(n, d);
  } catch (v) {
    this.onError(v);
  }
}
var Sr = !1, Yl = null, Zl = !1, Lo = null, gp = { onError: function(e) {
  Sr = !0, Yl = e;
} };
function vp(e, t, n, r, l, i, o, a, u) {
  Sr = !1, Yl = null, hp.apply(gp, arguments);
}
function yp(e, t, n, r, l, i, o, a, u) {
  if (vp.apply(this, arguments), Sr) {
    if (Sr) {
      var d = Yl;
      Sr = !1, Yl = null;
    } else throw Error(S(198));
    Zl || (Zl = !0, Lo = d);
  }
}
function hn(e) {
  var t = e, n = e;
  if (e.alternate) for (; t.return; ) t = t.return;
  else {
    e = t;
    do
      t = e, t.flags & 4098 && (n = t.return), e = t.return;
    while (e);
  }
  return t.tag === 3 ? n : null;
}
function gc(e) {
  if (e.tag === 13) {
    var t = e.memoizedState;
    if (t === null && (e = e.alternate, e !== null && (t = e.memoizedState)), t !== null) return t.dehydrated;
  }
  return null;
}
function Oa(e) {
  if (hn(e) !== e) throw Error(S(188));
}
function xp(e) {
  var t = e.alternate;
  if (!t) {
    if (t = hn(e), t === null) throw Error(S(188));
    return t !== e ? null : e;
  }
  for (var n = e, r = t; ; ) {
    var l = n.return;
    if (l === null) break;
    var i = l.alternate;
    if (i === null) {
      if (r = l.return, r !== null) {
        n = r;
        continue;
      }
      break;
    }
    if (l.child === i.child) {
      for (i = l.child; i; ) {
        if (i === n) return Oa(l), e;
        if (i === r) return Oa(l), t;
        i = i.sibling;
      }
      throw Error(S(188));
    }
    if (n.return !== r.return) n = l, r = i;
    else {
      for (var o = !1, a = l.child; a; ) {
        if (a === n) {
          o = !0, n = l, r = i;
          break;
        }
        if (a === r) {
          o = !0, r = l, n = i;
          break;
        }
        a = a.sibling;
      }
      if (!o) {
        for (a = i.child; a; ) {
          if (a === n) {
            o = !0, n = i, r = l;
            break;
          }
          if (a === r) {
            o = !0, r = i, n = l;
            break;
          }
          a = a.sibling;
        }
        if (!o) throw Error(S(189));
      }
    }
    if (n.alternate !== r) throw Error(S(190));
  }
  if (n.tag !== 3) throw Error(S(188));
  return n.stateNode.current === n ? e : t;
}
function vc(e) {
  return e = xp(e), e !== null ? yc(e) : null;
}
function yc(e) {
  if (e.tag === 5 || e.tag === 6) return e;
  for (e = e.child; e !== null; ) {
    var t = yc(e);
    if (t !== null) return t;
    e = e.sibling;
  }
  return null;
}
var xc = Be.unstable_scheduleCallback, Da = Be.unstable_cancelCallback, kp = Be.unstable_shouldYield, wp = Be.unstable_requestPaint, ce = Be.unstable_now, _p = Be.unstable_getCurrentPriorityLevel, ws = Be.unstable_ImmediatePriority, kc = Be.unstable_UserBlockingPriority, Jl = Be.unstable_NormalPriority, Sp = Be.unstable_LowPriority, wc = Be.unstable_IdlePriority, ki = null, ut = null;
function jp(e) {
  if (ut && typeof ut.onCommitFiberRoot == "function") try {
    ut.onCommitFiberRoot(ki, e, void 0, (e.current.flags & 128) === 128);
  } catch {
  }
}
var nt = Math.clz32 ? Math.clz32 : Np, Ep = Math.log, Tp = Math.LN2;
function Np(e) {
  return e >>>= 0, e === 0 ? 32 : 31 - (Ep(e) / Tp | 0) | 0;
}
var xl = 64, kl = 4194304;
function xr(e) {
  switch (e & -e) {
    case 1:
      return 1;
    case 2:
      return 2;
    case 4:
      return 4;
    case 8:
      return 8;
    case 16:
      return 16;
    case 32:
      return 32;
    case 64:
    case 128:
    case 256:
    case 512:
    case 1024:
    case 2048:
    case 4096:
    case 8192:
    case 16384:
    case 32768:
    case 65536:
    case 131072:
    case 262144:
    case 524288:
    case 1048576:
    case 2097152:
      return e & 4194240;
    case 4194304:
    case 8388608:
    case 16777216:
    case 33554432:
    case 67108864:
      return e & 130023424;
    case 134217728:
      return 134217728;
    case 268435456:
      return 268435456;
    case 536870912:
      return 536870912;
    case 1073741824:
      return 1073741824;
    default:
      return e;
  }
}
function ql(e, t) {
  var n = e.pendingLanes;
  if (n === 0) return 0;
  var r = 0, l = e.suspendedLanes, i = e.pingedLanes, o = n & 268435455;
  if (o !== 0) {
    var a = o & ~l;
    a !== 0 ? r = xr(a) : (i &= o, i !== 0 && (r = xr(i)));
  } else o = n & ~l, o !== 0 ? r = xr(o) : i !== 0 && (r = xr(i));
  if (r === 0) return 0;
  if (t !== 0 && t !== r && !(t & l) && (l = r & -r, i = t & -t, l >= i || l === 16 && (i & 4194240) !== 0)) return t;
  if (r & 4 && (r |= n & 16), t = e.entangledLanes, t !== 0) for (e = e.entanglements, t &= r; 0 < t; ) n = 31 - nt(t), l = 1 << n, r |= e[n], t &= ~l;
  return r;
}
function zp(e, t) {
  switch (e) {
    case 1:
    case 2:
    case 4:
      return t + 250;
    case 8:
    case 16:
    case 32:
    case 64:
    case 128:
    case 256:
    case 512:
    case 1024:
    case 2048:
    case 4096:
    case 8192:
    case 16384:
    case 32768:
    case 65536:
    case 131072:
    case 262144:
    case 524288:
    case 1048576:
    case 2097152:
      return t + 5e3;
    case 4194304:
    case 8388608:
    case 16777216:
    case 33554432:
    case 67108864:
      return -1;
    case 134217728:
    case 268435456:
    case 536870912:
    case 1073741824:
      return -1;
    default:
      return -1;
  }
}
function Cp(e, t) {
  for (var n = e.suspendedLanes, r = e.pingedLanes, l = e.expirationTimes, i = e.pendingLanes; 0 < i; ) {
    var o = 31 - nt(i), a = 1 << o, u = l[o];
    u === -1 ? (!(a & n) || a & r) && (l[o] = zp(a, t)) : u <= t && (e.expiredLanes |= a), i &= ~a;
  }
}
function Wo(e) {
  return e = e.pendingLanes & -1073741825, e !== 0 ? e : e & 1073741824 ? 1073741824 : 0;
}
function _c() {
  var e = xl;
  return xl <<= 1, !(xl & 4194240) && (xl = 64), e;
}
function Hi(e) {
  for (var t = [], n = 0; 31 > n; n++) t.push(e);
  return t;
}
function Zr(e, t, n) {
  e.pendingLanes |= t, t !== 536870912 && (e.suspendedLanes = 0, e.pingedLanes = 0), e = e.eventTimes, t = 31 - nt(t), e[t] = n;
}
function Pp(e, t) {
  var n = e.pendingLanes & ~t;
  e.pendingLanes = t, e.suspendedLanes = 0, e.pingedLanes = 0, e.expiredLanes &= t, e.mutableReadLanes &= t, e.entangledLanes &= t, t = e.entanglements;
  var r = e.eventTimes;
  for (e = e.expirationTimes; 0 < n; ) {
    var l = 31 - nt(n), i = 1 << l;
    t[l] = 0, r[l] = -1, e[l] = -1, n &= ~i;
  }
}
function _s(e, t) {
  var n = e.entangledLanes |= t;
  for (e = e.entanglements; n; ) {
    var r = 31 - nt(n), l = 1 << r;
    l & t | e[r] & t && (e[r] |= t), n &= ~l;
  }
}
var X = 0;
function Sc(e) {
  return e &= -e, 1 < e ? 4 < e ? e & 268435455 ? 16 : 536870912 : 4 : 1;
}
var jc, Ss, Ec, Tc, Nc, Oo = !1, wl = [], Mt = null, Rt = null, Bt = null, Dr = /* @__PURE__ */ new Map(), Fr = /* @__PURE__ */ new Map(), Ot = [], Ap = "mousedown mouseup touchcancel touchend touchstart auxclick dblclick pointercancel pointerdown pointerup dragend dragstart drop compositionend compositionstart keydown keypress keyup input textInput copy cut paste click change contextmenu reset submit".split(" ");
function Fa(e, t) {
  switch (e) {
    case "focusin":
    case "focusout":
      Mt = null;
      break;
    case "dragenter":
    case "dragleave":
      Rt = null;
      break;
    case "mouseover":
    case "mouseout":
      Bt = null;
      break;
    case "pointerover":
    case "pointerout":
      Dr.delete(t.pointerId);
      break;
    case "gotpointercapture":
    case "lostpointercapture":
      Fr.delete(t.pointerId);
  }
}
function ur(e, t, n, r, l, i) {
  return e === null || e.nativeEvent !== i ? (e = { blockedOn: t, domEventName: n, eventSystemFlags: r, nativeEvent: i, targetContainers: [l] }, t !== null && (t = qr(t), t !== null && Ss(t)), e) : (e.eventSystemFlags |= r, t = e.targetContainers, l !== null && t.indexOf(l) === -1 && t.push(l), e);
}
function Lp(e, t, n, r, l) {
  switch (t) {
    case "focusin":
      return Mt = ur(Mt, e, t, n, r, l), !0;
    case "dragenter":
      return Rt = ur(Rt, e, t, n, r, l), !0;
    case "mouseover":
      return Bt = ur(Bt, e, t, n, r, l), !0;
    case "pointerover":
      var i = l.pointerId;
      return Dr.set(i, ur(Dr.get(i) || null, e, t, n, r, l)), !0;
    case "gotpointercapture":
      return i = l.pointerId, Fr.set(i, ur(Fr.get(i) || null, e, t, n, r, l)), !0;
  }
  return !1;
}
function zc(e) {
  var t = rn(e.target);
  if (t !== null) {
    var n = hn(t);
    if (n !== null) {
      if (t = n.tag, t === 13) {
        if (t = gc(n), t !== null) {
          e.blockedOn = t, Nc(e.priority, function() {
            Ec(n);
          });
          return;
        }
      } else if (t === 3 && n.stateNode.current.memoizedState.isDehydrated) {
        e.blockedOn = n.tag === 3 ? n.stateNode.containerInfo : null;
        return;
      }
    }
  }
  e.blockedOn = null;
}
function Il(e) {
  if (e.blockedOn !== null) return !1;
  for (var t = e.targetContainers; 0 < t.length; ) {
    var n = Do(e.domEventName, e.eventSystemFlags, t[0], e.nativeEvent);
    if (n === null) {
      n = e.nativeEvent;
      var r = new n.constructor(n.type, n);
      Co = r, n.target.dispatchEvent(r), Co = null;
    } else return t = qr(n), t !== null && Ss(t), e.blockedOn = n, !1;
    t.shift();
  }
  return !0;
}
function Ia(e, t, n) {
  Il(e) && n.delete(t);
}
function Wp() {
  Oo = !1, Mt !== null && Il(Mt) && (Mt = null), Rt !== null && Il(Rt) && (Rt = null), Bt !== null && Il(Bt) && (Bt = null), Dr.forEach(Ia), Fr.forEach(Ia);
}
function cr(e, t) {
  e.blockedOn === t && (e.blockedOn = null, Oo || (Oo = !0, Be.unstable_scheduleCallback(Be.unstable_NormalPriority, Wp)));
}
function Ir(e) {
  function t(l) {
    return cr(l, e);
  }
  if (0 < wl.length) {
    cr(wl[0], e);
    for (var n = 1; n < wl.length; n++) {
      var r = wl[n];
      r.blockedOn === e && (r.blockedOn = null);
    }
  }
  for (Mt !== null && cr(Mt, e), Rt !== null && cr(Rt, e), Bt !== null && cr(Bt, e), Dr.forEach(t), Fr.forEach(t), n = 0; n < Ot.length; n++) r = Ot[n], r.blockedOn === e && (r.blockedOn = null);
  for (; 0 < Ot.length && (n = Ot[0], n.blockedOn === null); ) zc(n), n.blockedOn === null && Ot.shift();
}
var Mn = St.ReactCurrentBatchConfig, ei = !0;
function Op(e, t, n, r) {
  var l = X, i = Mn.transition;
  Mn.transition = null;
  try {
    X = 1, js(e, t, n, r);
  } finally {
    X = l, Mn.transition = i;
  }
}
function Dp(e, t, n, r) {
  var l = X, i = Mn.transition;
  Mn.transition = null;
  try {
    X = 4, js(e, t, n, r);
  } finally {
    X = l, Mn.transition = i;
  }
}
function js(e, t, n, r) {
  if (ei) {
    var l = Do(e, t, n, r);
    if (l === null) to(e, t, r, ti, n), Fa(e, r);
    else if (Lp(l, e, t, n, r)) r.stopPropagation();
    else if (Fa(e, r), t & 4 && -1 < Ap.indexOf(e)) {
      for (; l !== null; ) {
        var i = qr(l);
        if (i !== null && jc(i), i = Do(e, t, n, r), i === null && to(e, t, r, ti, n), i === l) break;
        l = i;
      }
      l !== null && r.stopPropagation();
    } else to(e, t, r, null, n);
  }
}
var ti = null;
function Do(e, t, n, r) {
  if (ti = null, e = ks(r), e = rn(e), e !== null) if (t = hn(e), t === null) e = null;
  else if (n = t.tag, n === 13) {
    if (e = gc(t), e !== null) return e;
    e = null;
  } else if (n === 3) {
    if (t.stateNode.current.memoizedState.isDehydrated) return t.tag === 3 ? t.stateNode.containerInfo : null;
    e = null;
  } else t !== e && (e = null);
  return ti = e, null;
}
function Cc(e) {
  switch (e) {
    case "cancel":
    case "click":
    case "close":
    case "contextmenu":
    case "copy":
    case "cut":
    case "auxclick":
    case "dblclick":
    case "dragend":
    case "dragstart":
    case "drop":
    case "focusin":
    case "focusout":
    case "input":
    case "invalid":
    case "keydown":
    case "keypress":
    case "keyup":
    case "mousedown":
    case "mouseup":
    case "paste":
    case "pause":
    case "play":
    case "pointercancel":
    case "pointerdown":
    case "pointerup":
    case "ratechange":
    case "reset":
    case "resize":
    case "seeked":
    case "submit":
    case "touchcancel":
    case "touchend":
    case "touchstart":
    case "volumechange":
    case "change":
    case "selectionchange":
    case "textInput":
    case "compositionstart":
    case "compositionend":
    case "compositionupdate":
    case "beforeblur":
    case "afterblur":
    case "beforeinput":
    case "blur":
    case "fullscreenchange":
    case "focus":
    case "hashchange":
    case "popstate":
    case "select":
    case "selectstart":
      return 1;
    case "drag":
    case "dragenter":
    case "dragexit":
    case "dragleave":
    case "dragover":
    case "mousemove":
    case "mouseout":
    case "mouseover":
    case "pointermove":
    case "pointerout":
    case "pointerover":
    case "scroll":
    case "toggle":
    case "touchmove":
    case "wheel":
    case "mouseenter":
    case "mouseleave":
    case "pointerenter":
    case "pointerleave":
      return 4;
    case "message":
      switch (_p()) {
        case ws:
          return 1;
        case kc:
          return 4;
        case Jl:
        case Sp:
          return 16;
        case wc:
          return 536870912;
        default:
          return 16;
      }
    default:
      return 16;
  }
}
var Ft = null, Es = null, Ml = null;
function Pc() {
  if (Ml) return Ml;
  var e, t = Es, n = t.length, r, l = "value" in Ft ? Ft.value : Ft.textContent, i = l.length;
  for (e = 0; e < n && t[e] === l[e]; e++) ;
  var o = n - e;
  for (r = 1; r <= o && t[n - r] === l[i - r]; r++) ;
  return Ml = l.slice(e, 1 < r ? 1 - r : void 0);
}
function Rl(e) {
  var t = e.keyCode;
  return "charCode" in e ? (e = e.charCode, e === 0 && t === 13 && (e = 13)) : e = t, e === 10 && (e = 13), 32 <= e || e === 13 ? e : 0;
}
function _l() {
  return !0;
}
function Ma() {
  return !1;
}
function Ue(e) {
  function t(n, r, l, i, o) {
    this._reactName = n, this._targetInst = l, this.type = r, this.nativeEvent = i, this.target = o, this.currentTarget = null;
    for (var a in e) e.hasOwnProperty(a) && (n = e[a], this[a] = n ? n(i) : i[a]);
    return this.isDefaultPrevented = (i.defaultPrevented != null ? i.defaultPrevented : i.returnValue === !1) ? _l : Ma, this.isPropagationStopped = Ma, this;
  }
  return se(t.prototype, { preventDefault: function() {
    this.defaultPrevented = !0;
    var n = this.nativeEvent;
    n && (n.preventDefault ? n.preventDefault() : typeof n.returnValue != "unknown" && (n.returnValue = !1), this.isDefaultPrevented = _l);
  }, stopPropagation: function() {
    var n = this.nativeEvent;
    n && (n.stopPropagation ? n.stopPropagation() : typeof n.cancelBubble != "unknown" && (n.cancelBubble = !0), this.isPropagationStopped = _l);
  }, persist: function() {
  }, isPersistent: _l }), t;
}
var Zn = { eventPhase: 0, bubbles: 0, cancelable: 0, timeStamp: function(e) {
  return e.timeStamp || Date.now();
}, defaultPrevented: 0, isTrusted: 0 }, Ts = Ue(Zn), Jr = se({}, Zn, { view: 0, detail: 0 }), Fp = Ue(Jr), Qi, bi, dr, wi = se({}, Jr, { screenX: 0, screenY: 0, clientX: 0, clientY: 0, pageX: 0, pageY: 0, ctrlKey: 0, shiftKey: 0, altKey: 0, metaKey: 0, getModifierState: Ns, button: 0, buttons: 0, relatedTarget: function(e) {
  return e.relatedTarget === void 0 ? e.fromElement === e.srcElement ? e.toElement : e.fromElement : e.relatedTarget;
}, movementX: function(e) {
  return "movementX" in e ? e.movementX : (e !== dr && (dr && e.type === "mousemove" ? (Qi = e.screenX - dr.screenX, bi = e.screenY - dr.screenY) : bi = Qi = 0, dr = e), Qi);
}, movementY: function(e) {
  return "movementY" in e ? e.movementY : bi;
} }), Ra = Ue(wi), Ip = se({}, wi, { dataTransfer: 0 }), Mp = Ue(Ip), Rp = se({}, Jr, { relatedTarget: 0 }), Gi = Ue(Rp), Bp = se({}, Zn, { animationName: 0, elapsedTime: 0, pseudoElement: 0 }), $p = Ue(Bp), Up = se({}, Zn, { clipboardData: function(e) {
  return "clipboardData" in e ? e.clipboardData : window.clipboardData;
} }), Kp = Ue(Up), Vp = se({}, Zn, { data: 0 }), Ba = Ue(Vp), Hp = {
  Esc: "Escape",
  Spacebar: " ",
  Left: "ArrowLeft",
  Up: "ArrowUp",
  Right: "ArrowRight",
  Down: "ArrowDown",
  Del: "Delete",
  Win: "OS",
  Menu: "ContextMenu",
  Apps: "ContextMenu",
  Scroll: "ScrollLock",
  MozPrintableKey: "Unidentified"
}, Qp = {
  8: "Backspace",
  9: "Tab",
  12: "Clear",
  13: "Enter",
  16: "Shift",
  17: "Control",
  18: "Alt",
  19: "Pause",
  20: "CapsLock",
  27: "Escape",
  32: " ",
  33: "PageUp",
  34: "PageDown",
  35: "End",
  36: "Home",
  37: "ArrowLeft",
  38: "ArrowUp",
  39: "ArrowRight",
  40: "ArrowDown",
  45: "Insert",
  46: "Delete",
  112: "F1",
  113: "F2",
  114: "F3",
  115: "F4",
  116: "F5",
  117: "F6",
  118: "F7",
  119: "F8",
  120: "F9",
  121: "F10",
  122: "F11",
  123: "F12",
  144: "NumLock",
  145: "ScrollLock",
  224: "Meta"
}, bp = { Alt: "altKey", Control: "ctrlKey", Meta: "metaKey", Shift: "shiftKey" };
function Gp(e) {
  var t = this.nativeEvent;
  return t.getModifierState ? t.getModifierState(e) : (e = bp[e]) ? !!t[e] : !1;
}
function Ns() {
  return Gp;
}
var Xp = se({}, Jr, { key: function(e) {
  if (e.key) {
    var t = Hp[e.key] || e.key;
    if (t !== "Unidentified") return t;
  }
  return e.type === "keypress" ? (e = Rl(e), e === 13 ? "Enter" : String.fromCharCode(e)) : e.type === "keydown" || e.type === "keyup" ? Qp[e.keyCode] || "Unidentified" : "";
}, code: 0, location: 0, ctrlKey: 0, shiftKey: 0, altKey: 0, metaKey: 0, repeat: 0, locale: 0, getModifierState: Ns, charCode: function(e) {
  return e.type === "keypress" ? Rl(e) : 0;
}, keyCode: function(e) {
  return e.type === "keydown" || e.type === "keyup" ? e.keyCode : 0;
}, which: function(e) {
  return e.type === "keypress" ? Rl(e) : e.type === "keydown" || e.type === "keyup" ? e.keyCode : 0;
} }), Yp = Ue(Xp), Zp = se({}, wi, { pointerId: 0, width: 0, height: 0, pressure: 0, tangentialPressure: 0, tiltX: 0, tiltY: 0, twist: 0, pointerType: 0, isPrimary: 0 }), $a = Ue(Zp), Jp = se({}, Jr, { touches: 0, targetTouches: 0, changedTouches: 0, altKey: 0, metaKey: 0, ctrlKey: 0, shiftKey: 0, getModifierState: Ns }), qp = Ue(Jp), em = se({}, Zn, { propertyName: 0, elapsedTime: 0, pseudoElement: 0 }), tm = Ue(em), nm = se({}, wi, {
  deltaX: function(e) {
    return "deltaX" in e ? e.deltaX : "wheelDeltaX" in e ? -e.wheelDeltaX : 0;
  },
  deltaY: function(e) {
    return "deltaY" in e ? e.deltaY : "wheelDeltaY" in e ? -e.wheelDeltaY : "wheelDelta" in e ? -e.wheelDelta : 0;
  },
  deltaZ: 0,
  deltaMode: 0
}), rm = Ue(nm), lm = [9, 13, 27, 32], zs = xt && "CompositionEvent" in window, jr = null;
xt && "documentMode" in document && (jr = document.documentMode);
var im = xt && "TextEvent" in window && !jr, Ac = xt && (!zs || jr && 8 < jr && 11 >= jr), Ua = " ", Ka = !1;
function Lc(e, t) {
  switch (e) {
    case "keyup":
      return lm.indexOf(t.keyCode) !== -1;
    case "keydown":
      return t.keyCode !== 229;
    case "keypress":
    case "mousedown":
    case "focusout":
      return !0;
    default:
      return !1;
  }
}
function Wc(e) {
  return e = e.detail, typeof e == "object" && "data" in e ? e.data : null;
}
var En = !1;
function om(e, t) {
  switch (e) {
    case "compositionend":
      return Wc(t);
    case "keypress":
      return t.which !== 32 ? null : (Ka = !0, Ua);
    case "textInput":
      return e = t.data, e === Ua && Ka ? null : e;
    default:
      return null;
  }
}
function sm(e, t) {
  if (En) return e === "compositionend" || !zs && Lc(e, t) ? (e = Pc(), Ml = Es = Ft = null, En = !1, e) : null;
  switch (e) {
    case "paste":
      return null;
    case "keypress":
      if (!(t.ctrlKey || t.altKey || t.metaKey) || t.ctrlKey && t.altKey) {
        if (t.char && 1 < t.char.length) return t.char;
        if (t.which) return String.fromCharCode(t.which);
      }
      return null;
    case "compositionend":
      return Ac && t.locale !== "ko" ? null : t.data;
    default:
      return null;
  }
}
var am = { color: !0, date: !0, datetime: !0, "datetime-local": !0, email: !0, month: !0, number: !0, password: !0, range: !0, search: !0, tel: !0, text: !0, time: !0, url: !0, week: !0 };
function Va(e) {
  var t = e && e.nodeName && e.nodeName.toLowerCase();
  return t === "input" ? !!am[e.type] : t === "textarea";
}
function Oc(e, t, n, r) {
  dc(r), t = ni(t, "onChange"), 0 < t.length && (n = new Ts("onChange", "change", null, n, r), e.push({ event: n, listeners: t }));
}
var Er = null, Mr = null;
function um(e) {
  Hc(e, 0);
}
function _i(e) {
  var t = zn(e);
  if (lc(t)) return e;
}
function cm(e, t) {
  if (e === "change") return t;
}
var Dc = !1;
if (xt) {
  var Xi;
  if (xt) {
    var Yi = "oninput" in document;
    if (!Yi) {
      var Ha = document.createElement("div");
      Ha.setAttribute("oninput", "return;"), Yi = typeof Ha.oninput == "function";
    }
    Xi = Yi;
  } else Xi = !1;
  Dc = Xi && (!document.documentMode || 9 < document.documentMode);
}
function Qa() {
  Er && (Er.detachEvent("onpropertychange", Fc), Mr = Er = null);
}
function Fc(e) {
  if (e.propertyName === "value" && _i(Mr)) {
    var t = [];
    Oc(t, Mr, e, ks(e)), hc(um, t);
  }
}
function dm(e, t, n) {
  e === "focusin" ? (Qa(), Er = t, Mr = n, Er.attachEvent("onpropertychange", Fc)) : e === "focusout" && Qa();
}
function fm(e) {
  if (e === "selectionchange" || e === "keyup" || e === "keydown") return _i(Mr);
}
function pm(e, t) {
  if (e === "click") return _i(t);
}
function mm(e, t) {
  if (e === "input" || e === "change") return _i(t);
}
function hm(e, t) {
  return e === t && (e !== 0 || 1 / e === 1 / t) || e !== e && t !== t;
}
var lt = typeof Object.is == "function" ? Object.is : hm;
function Rr(e, t) {
  if (lt(e, t)) return !0;
  if (typeof e != "object" || e === null || typeof t != "object" || t === null) return !1;
  var n = Object.keys(e), r = Object.keys(t);
  if (n.length !== r.length) return !1;
  for (r = 0; r < n.length; r++) {
    var l = n[r];
    if (!vo.call(t, l) || !lt(e[l], t[l])) return !1;
  }
  return !0;
}
function ba(e) {
  for (; e && e.firstChild; ) e = e.firstChild;
  return e;
}
function Ga(e, t) {
  var n = ba(e);
  e = 0;
  for (var r; n; ) {
    if (n.nodeType === 3) {
      if (r = e + n.textContent.length, e <= t && r >= t) return { node: n, offset: t - e };
      e = r;
    }
    e: {
      for (; n; ) {
        if (n.nextSibling) {
          n = n.nextSibling;
          break e;
        }
        n = n.parentNode;
      }
      n = void 0;
    }
    n = ba(n);
  }
}
function Ic(e, t) {
  return e && t ? e === t ? !0 : e && e.nodeType === 3 ? !1 : t && t.nodeType === 3 ? Ic(e, t.parentNode) : "contains" in e ? e.contains(t) : e.compareDocumentPosition ? !!(e.compareDocumentPosition(t) & 16) : !1 : !1;
}
function Mc() {
  for (var e = window, t = Xl(); t instanceof e.HTMLIFrameElement; ) {
    try {
      var n = typeof t.contentWindow.location.href == "string";
    } catch {
      n = !1;
    }
    if (n) e = t.contentWindow;
    else break;
    t = Xl(e.document);
  }
  return t;
}
function Cs(e) {
  var t = e && e.nodeName && e.nodeName.toLowerCase();
  return t && (t === "input" && (e.type === "text" || e.type === "search" || e.type === "tel" || e.type === "url" || e.type === "password") || t === "textarea" || e.contentEditable === "true");
}
function gm(e) {
  var t = Mc(), n = e.focusedElem, r = e.selectionRange;
  if (t !== n && n && n.ownerDocument && Ic(n.ownerDocument.documentElement, n)) {
    if (r !== null && Cs(n)) {
      if (t = r.start, e = r.end, e === void 0 && (e = t), "selectionStart" in n) n.selectionStart = t, n.selectionEnd = Math.min(e, n.value.length);
      else if (e = (t = n.ownerDocument || document) && t.defaultView || window, e.getSelection) {
        e = e.getSelection();
        var l = n.textContent.length, i = Math.min(r.start, l);
        r = r.end === void 0 ? i : Math.min(r.end, l), !e.extend && i > r && (l = r, r = i, i = l), l = Ga(n, i);
        var o = Ga(
          n,
          r
        );
        l && o && (e.rangeCount !== 1 || e.anchorNode !== l.node || e.anchorOffset !== l.offset || e.focusNode !== o.node || e.focusOffset !== o.offset) && (t = t.createRange(), t.setStart(l.node, l.offset), e.removeAllRanges(), i > r ? (e.addRange(t), e.extend(o.node, o.offset)) : (t.setEnd(o.node, o.offset), e.addRange(t)));
      }
    }
    for (t = [], e = n; e = e.parentNode; ) e.nodeType === 1 && t.push({ element: e, left: e.scrollLeft, top: e.scrollTop });
    for (typeof n.focus == "function" && n.focus(), n = 0; n < t.length; n++) e = t[n], e.element.scrollLeft = e.left, e.element.scrollTop = e.top;
  }
}
var vm = xt && "documentMode" in document && 11 >= document.documentMode, Tn = null, Fo = null, Tr = null, Io = !1;
function Xa(e, t, n) {
  var r = n.window === n ? n.document : n.nodeType === 9 ? n : n.ownerDocument;
  Io || Tn == null || Tn !== Xl(r) || (r = Tn, "selectionStart" in r && Cs(r) ? r = { start: r.selectionStart, end: r.selectionEnd } : (r = (r.ownerDocument && r.ownerDocument.defaultView || window).getSelection(), r = { anchorNode: r.anchorNode, anchorOffset: r.anchorOffset, focusNode: r.focusNode, focusOffset: r.focusOffset }), Tr && Rr(Tr, r) || (Tr = r, r = ni(Fo, "onSelect"), 0 < r.length && (t = new Ts("onSelect", "select", null, t, n), e.push({ event: t, listeners: r }), t.target = Tn)));
}
function Sl(e, t) {
  var n = {};
  return n[e.toLowerCase()] = t.toLowerCase(), n["Webkit" + e] = "webkit" + t, n["Moz" + e] = "moz" + t, n;
}
var Nn = { animationend: Sl("Animation", "AnimationEnd"), animationiteration: Sl("Animation", "AnimationIteration"), animationstart: Sl("Animation", "AnimationStart"), transitionend: Sl("Transition", "TransitionEnd") }, Zi = {}, Rc = {};
xt && (Rc = document.createElement("div").style, "AnimationEvent" in window || (delete Nn.animationend.animation, delete Nn.animationiteration.animation, delete Nn.animationstart.animation), "TransitionEvent" in window || delete Nn.transitionend.transition);
function Si(e) {
  if (Zi[e]) return Zi[e];
  if (!Nn[e]) return e;
  var t = Nn[e], n;
  for (n in t) if (t.hasOwnProperty(n) && n in Rc) return Zi[e] = t[n];
  return e;
}
var Bc = Si("animationend"), $c = Si("animationiteration"), Uc = Si("animationstart"), Kc = Si("transitionend"), Vc = /* @__PURE__ */ new Map(), Ya = "abort auxClick cancel canPlay canPlayThrough click close contextMenu copy cut drag dragEnd dragEnter dragExit dragLeave dragOver dragStart drop durationChange emptied encrypted ended error gotPointerCapture input invalid keyDown keyPress keyUp load loadedData loadedMetadata loadStart lostPointerCapture mouseDown mouseMove mouseOut mouseOver mouseUp paste pause play playing pointerCancel pointerDown pointerMove pointerOut pointerOver pointerUp progress rateChange reset resize seeked seeking stalled submit suspend timeUpdate touchCancel touchEnd touchStart volumeChange scroll toggle touchMove waiting wheel".split(" ");
function Gt(e, t) {
  Vc.set(e, t), mn(t, [e]);
}
for (var Ji = 0; Ji < Ya.length; Ji++) {
  var qi = Ya[Ji], ym = qi.toLowerCase(), xm = qi[0].toUpperCase() + qi.slice(1);
  Gt(ym, "on" + xm);
}
Gt(Bc, "onAnimationEnd");
Gt($c, "onAnimationIteration");
Gt(Uc, "onAnimationStart");
Gt("dblclick", "onDoubleClick");
Gt("focusin", "onFocus");
Gt("focusout", "onBlur");
Gt(Kc, "onTransitionEnd");
$n("onMouseEnter", ["mouseout", "mouseover"]);
$n("onMouseLeave", ["mouseout", "mouseover"]);
$n("onPointerEnter", ["pointerout", "pointerover"]);
$n("onPointerLeave", ["pointerout", "pointerover"]);
mn("onChange", "change click focusin focusout input keydown keyup selectionchange".split(" "));
mn("onSelect", "focusout contextmenu dragend focusin keydown keyup mousedown mouseup selectionchange".split(" "));
mn("onBeforeInput", ["compositionend", "keypress", "textInput", "paste"]);
mn("onCompositionEnd", "compositionend focusout keydown keypress keyup mousedown".split(" "));
mn("onCompositionStart", "compositionstart focusout keydown keypress keyup mousedown".split(" "));
mn("onCompositionUpdate", "compositionupdate focusout keydown keypress keyup mousedown".split(" "));
var kr = "abort canplay canplaythrough durationchange emptied encrypted ended error loadeddata loadedmetadata loadstart pause play playing progress ratechange resize seeked seeking stalled suspend timeupdate volumechange waiting".split(" "), km = new Set("cancel close invalid load scroll toggle".split(" ").concat(kr));
function Za(e, t, n) {
  var r = e.type || "unknown-event";
  e.currentTarget = n, yp(r, t, void 0, e), e.currentTarget = null;
}
function Hc(e, t) {
  t = (t & 4) !== 0;
  for (var n = 0; n < e.length; n++) {
    var r = e[n], l = r.event;
    r = r.listeners;
    e: {
      var i = void 0;
      if (t) for (var o = r.length - 1; 0 <= o; o--) {
        var a = r[o], u = a.instance, d = a.currentTarget;
        if (a = a.listener, u !== i && l.isPropagationStopped()) break e;
        Za(l, a, d), i = u;
      }
      else for (o = 0; o < r.length; o++) {
        if (a = r[o], u = a.instance, d = a.currentTarget, a = a.listener, u !== i && l.isPropagationStopped()) break e;
        Za(l, a, d), i = u;
      }
    }
  }
  if (Zl) throw e = Lo, Zl = !1, Lo = null, e;
}
function J(e, t) {
  var n = t[Uo];
  n === void 0 && (n = t[Uo] = /* @__PURE__ */ new Set());
  var r = e + "__bubble";
  n.has(r) || (Qc(t, e, 2, !1), n.add(r));
}
function eo(e, t, n) {
  var r = 0;
  t && (r |= 4), Qc(n, e, r, t);
}
var jl = "_reactListening" + Math.random().toString(36).slice(2);
function Br(e) {
  if (!e[jl]) {
    e[jl] = !0, qu.forEach(function(n) {
      n !== "selectionchange" && (km.has(n) || eo(n, !1, e), eo(n, !0, e));
    });
    var t = e.nodeType === 9 ? e : e.ownerDocument;
    t === null || t[jl] || (t[jl] = !0, eo("selectionchange", !1, t));
  }
}
function Qc(e, t, n, r) {
  switch (Cc(t)) {
    case 1:
      var l = Op;
      break;
    case 4:
      l = Dp;
      break;
    default:
      l = js;
  }
  n = l.bind(null, t, n, e), l = void 0, !Ao || t !== "touchstart" && t !== "touchmove" && t !== "wheel" || (l = !0), r ? l !== void 0 ? e.addEventListener(t, n, { capture: !0, passive: l }) : e.addEventListener(t, n, !0) : l !== void 0 ? e.addEventListener(t, n, { passive: l }) : e.addEventListener(t, n, !1);
}
function to(e, t, n, r, l) {
  var i = r;
  if (!(t & 1) && !(t & 2) && r !== null) e: for (; ; ) {
    if (r === null) return;
    var o = r.tag;
    if (o === 3 || o === 4) {
      var a = r.stateNode.containerInfo;
      if (a === l || a.nodeType === 8 && a.parentNode === l) break;
      if (o === 4) for (o = r.return; o !== null; ) {
        var u = o.tag;
        if ((u === 3 || u === 4) && (u = o.stateNode.containerInfo, u === l || u.nodeType === 8 && u.parentNode === l)) return;
        o = o.return;
      }
      for (; a !== null; ) {
        if (o = rn(a), o === null) return;
        if (u = o.tag, u === 5 || u === 6) {
          r = i = o;
          continue e;
        }
        a = a.parentNode;
      }
    }
    r = r.return;
  }
  hc(function() {
    var d = i, v = ks(n), h = [];
    e: {
      var g = Vc.get(e);
      if (g !== void 0) {
        var x = Ts, j = e;
        switch (e) {
          case "keypress":
            if (Rl(n) === 0) break e;
          case "keydown":
          case "keyup":
            x = Yp;
            break;
          case "focusin":
            j = "focus", x = Gi;
            break;
          case "focusout":
            j = "blur", x = Gi;
            break;
          case "beforeblur":
          case "afterblur":
            x = Gi;
            break;
          case "click":
            if (n.button === 2) break e;
          case "auxclick":
          case "dblclick":
          case "mousedown":
          case "mousemove":
          case "mouseup":
          case "mouseout":
          case "mouseover":
          case "contextmenu":
            x = Ra;
            break;
          case "drag":
          case "dragend":
          case "dragenter":
          case "dragexit":
          case "dragleave":
          case "dragover":
          case "dragstart":
          case "drop":
            x = Mp;
            break;
          case "touchcancel":
          case "touchend":
          case "touchmove":
          case "touchstart":
            x = qp;
            break;
          case Bc:
          case $c:
          case Uc:
            x = $p;
            break;
          case Kc:
            x = tm;
            break;
          case "scroll":
            x = Fp;
            break;
          case "wheel":
            x = rm;
            break;
          case "copy":
          case "cut":
          case "paste":
            x = Kp;
            break;
          case "gotpointercapture":
          case "lostpointercapture":
          case "pointercancel":
          case "pointerdown":
          case "pointermove":
          case "pointerout":
          case "pointerover":
          case "pointerup":
            x = $a;
        }
        var N = (t & 4) !== 0, H = !N && e === "scroll", p = N ? g !== null ? g + "Capture" : null : g;
        N = [];
        for (var c = d, m; c !== null; ) {
          m = c;
          var _ = m.stateNode;
          if (m.tag === 5 && _ !== null && (m = _, p !== null && (_ = Or(c, p), _ != null && N.push($r(c, _, m)))), H) break;
          c = c.return;
        }
        0 < N.length && (g = new x(g, j, null, n, v), h.push({ event: g, listeners: N }));
      }
    }
    if (!(t & 7)) {
      e: {
        if (g = e === "mouseover" || e === "pointerover", x = e === "mouseout" || e === "pointerout", g && n !== Co && (j = n.relatedTarget || n.fromElement) && (rn(j) || j[kt])) break e;
        if ((x || g) && (g = v.window === v ? v : (g = v.ownerDocument) ? g.defaultView || g.parentWindow : window, x ? (j = n.relatedTarget || n.toElement, x = d, j = j ? rn(j) : null, j !== null && (H = hn(j), j !== H || j.tag !== 5 && j.tag !== 6) && (j = null)) : (x = null, j = d), x !== j)) {
          if (N = Ra, _ = "onMouseLeave", p = "onMouseEnter", c = "mouse", (e === "pointerout" || e === "pointerover") && (N = $a, _ = "onPointerLeave", p = "onPointerEnter", c = "pointer"), H = x == null ? g : zn(x), m = j == null ? g : zn(j), g = new N(_, c + "leave", x, n, v), g.target = H, g.relatedTarget = m, _ = null, rn(v) === d && (N = new N(p, c + "enter", j, n, v), N.target = m, N.relatedTarget = H, _ = N), H = _, x && j) t: {
            for (N = x, p = j, c = 0, m = N; m; m = _n(m)) c++;
            for (m = 0, _ = p; _; _ = _n(_)) m++;
            for (; 0 < c - m; ) N = _n(N), c--;
            for (; 0 < m - c; ) p = _n(p), m--;
            for (; c--; ) {
              if (N === p || p !== null && N === p.alternate) break t;
              N = _n(N), p = _n(p);
            }
            N = null;
          }
          else N = null;
          x !== null && Ja(h, g, x, N, !1), j !== null && H !== null && Ja(h, H, j, N, !0);
        }
      }
      e: {
        if (g = d ? zn(d) : window, x = g.nodeName && g.nodeName.toLowerCase(), x === "select" || x === "input" && g.type === "file") var E = cm;
        else if (Va(g)) if (Dc) E = mm;
        else {
          E = fm;
          var A = dm;
        }
        else (x = g.nodeName) && x.toLowerCase() === "input" && (g.type === "checkbox" || g.type === "radio") && (E = pm);
        if (E && (E = E(e, d))) {
          Oc(h, E, n, v);
          break e;
        }
        A && A(e, g, d), e === "focusout" && (A = g._wrapperState) && A.controlled && g.type === "number" && jo(g, "number", g.value);
      }
      switch (A = d ? zn(d) : window, e) {
        case "focusin":
          (Va(A) || A.contentEditable === "true") && (Tn = A, Fo = d, Tr = null);
          break;
        case "focusout":
          Tr = Fo = Tn = null;
          break;
        case "mousedown":
          Io = !0;
          break;
        case "contextmenu":
        case "mouseup":
        case "dragend":
          Io = !1, Xa(h, n, v);
          break;
        case "selectionchange":
          if (vm) break;
        case "keydown":
        case "keyup":
          Xa(h, n, v);
      }
      var W;
      if (zs) e: {
        switch (e) {
          case "compositionstart":
            var F = "onCompositionStart";
            break e;
          case "compositionend":
            F = "onCompositionEnd";
            break e;
          case "compositionupdate":
            F = "onCompositionUpdate";
            break e;
        }
        F = void 0;
      }
      else En ? Lc(e, n) && (F = "onCompositionEnd") : e === "keydown" && n.keyCode === 229 && (F = "onCompositionStart");
      F && (Ac && n.locale !== "ko" && (En || F !== "onCompositionStart" ? F === "onCompositionEnd" && En && (W = Pc()) : (Ft = v, Es = "value" in Ft ? Ft.value : Ft.textContent, En = !0)), A = ni(d, F), 0 < A.length && (F = new Ba(F, e, null, n, v), h.push({ event: F, listeners: A }), W ? F.data = W : (W = Wc(n), W !== null && (F.data = W)))), (W = im ? om(e, n) : sm(e, n)) && (d = ni(d, "onBeforeInput"), 0 < d.length && (v = new Ba("onBeforeInput", "beforeinput", null, n, v), h.push({ event: v, listeners: d }), v.data = W));
    }
    Hc(h, t);
  });
}
function $r(e, t, n) {
  return { instance: e, listener: t, currentTarget: n };
}
function ni(e, t) {
  for (var n = t + "Capture", r = []; e !== null; ) {
    var l = e, i = l.stateNode;
    l.tag === 5 && i !== null && (l = i, i = Or(e, n), i != null && r.unshift($r(e, i, l)), i = Or(e, t), i != null && r.push($r(e, i, l))), e = e.return;
  }
  return r;
}
function _n(e) {
  if (e === null) return null;
  do
    e = e.return;
  while (e && e.tag !== 5);
  return e || null;
}
function Ja(e, t, n, r, l) {
  for (var i = t._reactName, o = []; n !== null && n !== r; ) {
    var a = n, u = a.alternate, d = a.stateNode;
    if (u !== null && u === r) break;
    a.tag === 5 && d !== null && (a = d, l ? (u = Or(n, i), u != null && o.unshift($r(n, u, a))) : l || (u = Or(n, i), u != null && o.push($r(n, u, a)))), n = n.return;
  }
  o.length !== 0 && e.push({ event: t, listeners: o });
}
var wm = /\r\n?/g, _m = /\u0000|\uFFFD/g;
function qa(e) {
  return (typeof e == "string" ? e : "" + e).replace(wm, `
`).replace(_m, "");
}
function El(e, t, n) {
  if (t = qa(t), qa(e) !== t && n) throw Error(S(425));
}
function ri() {
}
var Mo = null, Ro = null;
function Bo(e, t) {
  return e === "textarea" || e === "noscript" || typeof t.children == "string" || typeof t.children == "number" || typeof t.dangerouslySetInnerHTML == "object" && t.dangerouslySetInnerHTML !== null && t.dangerouslySetInnerHTML.__html != null;
}
var $o = typeof setTimeout == "function" ? setTimeout : void 0, Sm = typeof clearTimeout == "function" ? clearTimeout : void 0, eu = typeof Promise == "function" ? Promise : void 0, jm = typeof queueMicrotask == "function" ? queueMicrotask : typeof eu < "u" ? function(e) {
  return eu.resolve(null).then(e).catch(Em);
} : $o;
function Em(e) {
  setTimeout(function() {
    throw e;
  });
}
function no(e, t) {
  var n = t, r = 0;
  do {
    var l = n.nextSibling;
    if (e.removeChild(n), l && l.nodeType === 8) if (n = l.data, n === "/$") {
      if (r === 0) {
        e.removeChild(l), Ir(t);
        return;
      }
      r--;
    } else n !== "$" && n !== "$?" && n !== "$!" || r++;
    n = l;
  } while (n);
  Ir(t);
}
function $t(e) {
  for (; e != null; e = e.nextSibling) {
    var t = e.nodeType;
    if (t === 1 || t === 3) break;
    if (t === 8) {
      if (t = e.data, t === "$" || t === "$!" || t === "$?") break;
      if (t === "/$") return null;
    }
  }
  return e;
}
function tu(e) {
  e = e.previousSibling;
  for (var t = 0; e; ) {
    if (e.nodeType === 8) {
      var n = e.data;
      if (n === "$" || n === "$!" || n === "$?") {
        if (t === 0) return e;
        t--;
      } else n === "/$" && t++;
    }
    e = e.previousSibling;
  }
  return null;
}
var Jn = Math.random().toString(36).slice(2), at = "__reactFiber$" + Jn, Ur = "__reactProps$" + Jn, kt = "__reactContainer$" + Jn, Uo = "__reactEvents$" + Jn, Tm = "__reactListeners$" + Jn, Nm = "__reactHandles$" + Jn;
function rn(e) {
  var t = e[at];
  if (t) return t;
  for (var n = e.parentNode; n; ) {
    if (t = n[kt] || n[at]) {
      if (n = t.alternate, t.child !== null || n !== null && n.child !== null) for (e = tu(e); e !== null; ) {
        if (n = e[at]) return n;
        e = tu(e);
      }
      return t;
    }
    e = n, n = e.parentNode;
  }
  return null;
}
function qr(e) {
  return e = e[at] || e[kt], !e || e.tag !== 5 && e.tag !== 6 && e.tag !== 13 && e.tag !== 3 ? null : e;
}
function zn(e) {
  if (e.tag === 5 || e.tag === 6) return e.stateNode;
  throw Error(S(33));
}
function ji(e) {
  return e[Ur] || null;
}
var Ko = [], Cn = -1;
function Xt(e) {
  return { current: e };
}
function q(e) {
  0 > Cn || (e.current = Ko[Cn], Ko[Cn] = null, Cn--);
}
function Z(e, t) {
  Cn++, Ko[Cn] = e.current, e.current = t;
}
var bt = {}, Ee = Xt(bt), Oe = Xt(!1), un = bt;
function Un(e, t) {
  var n = e.type.contextTypes;
  if (!n) return bt;
  var r = e.stateNode;
  if (r && r.__reactInternalMemoizedUnmaskedChildContext === t) return r.__reactInternalMemoizedMaskedChildContext;
  var l = {}, i;
  for (i in n) l[i] = t[i];
  return r && (e = e.stateNode, e.__reactInternalMemoizedUnmaskedChildContext = t, e.__reactInternalMemoizedMaskedChildContext = l), l;
}
function De(e) {
  return e = e.childContextTypes, e != null;
}
function li() {
  q(Oe), q(Ee);
}
function nu(e, t, n) {
  if (Ee.current !== bt) throw Error(S(168));
  Z(Ee, t), Z(Oe, n);
}
function bc(e, t, n) {
  var r = e.stateNode;
  if (t = t.childContextTypes, typeof r.getChildContext != "function") return n;
  r = r.getChildContext();
  for (var l in r) if (!(l in t)) throw Error(S(108, dp(e) || "Unknown", l));
  return se({}, n, r);
}
function ii(e) {
  return e = (e = e.stateNode) && e.__reactInternalMemoizedMergedChildContext || bt, un = Ee.current, Z(Ee, e), Z(Oe, Oe.current), !0;
}
function ru(e, t, n) {
  var r = e.stateNode;
  if (!r) throw Error(S(169));
  n ? (e = bc(e, t, un), r.__reactInternalMemoizedMergedChildContext = e, q(Oe), q(Ee), Z(Ee, e)) : q(Oe), Z(Oe, n);
}
var ht = null, Ei = !1, ro = !1;
function Gc(e) {
  ht === null ? ht = [e] : ht.push(e);
}
function zm(e) {
  Ei = !0, Gc(e);
}
function Yt() {
  if (!ro && ht !== null) {
    ro = !0;
    var e = 0, t = X;
    try {
      var n = ht;
      for (X = 1; e < n.length; e++) {
        var r = n[e];
        do
          r = r(!0);
        while (r !== null);
      }
      ht = null, Ei = !1;
    } catch (l) {
      throw ht !== null && (ht = ht.slice(e + 1)), xc(ws, Yt), l;
    } finally {
      X = t, ro = !1;
    }
  }
  return null;
}
var Pn = [], An = 0, oi = null, si = 0, He = [], Qe = 0, cn = null, gt = 1, vt = "";
function en(e, t) {
  Pn[An++] = si, Pn[An++] = oi, oi = e, si = t;
}
function Xc(e, t, n) {
  He[Qe++] = gt, He[Qe++] = vt, He[Qe++] = cn, cn = e;
  var r = gt;
  e = vt;
  var l = 32 - nt(r) - 1;
  r &= ~(1 << l), n += 1;
  var i = 32 - nt(t) + l;
  if (30 < i) {
    var o = l - l % 5;
    i = (r & (1 << o) - 1).toString(32), r >>= o, l -= o, gt = 1 << 32 - nt(t) + l | n << l | r, vt = i + e;
  } else gt = 1 << i | n << l | r, vt = e;
}
function Ps(e) {
  e.return !== null && (en(e, 1), Xc(e, 1, 0));
}
function As(e) {
  for (; e === oi; ) oi = Pn[--An], Pn[An] = null, si = Pn[--An], Pn[An] = null;
  for (; e === cn; ) cn = He[--Qe], He[Qe] = null, vt = He[--Qe], He[Qe] = null, gt = He[--Qe], He[Qe] = null;
}
var Re = null, Me = null, te = !1, tt = null;
function Yc(e, t) {
  var n = be(5, null, null, 0);
  n.elementType = "DELETED", n.stateNode = t, n.return = e, t = e.deletions, t === null ? (e.deletions = [n], e.flags |= 16) : t.push(n);
}
function lu(e, t) {
  switch (e.tag) {
    case 5:
      var n = e.type;
      return t = t.nodeType !== 1 || n.toLowerCase() !== t.nodeName.toLowerCase() ? null : t, t !== null ? (e.stateNode = t, Re = e, Me = $t(t.firstChild), !0) : !1;
    case 6:
      return t = e.pendingProps === "" || t.nodeType !== 3 ? null : t, t !== null ? (e.stateNode = t, Re = e, Me = null, !0) : !1;
    case 13:
      return t = t.nodeType !== 8 ? null : t, t !== null ? (n = cn !== null ? { id: gt, overflow: vt } : null, e.memoizedState = { dehydrated: t, treeContext: n, retryLane: 1073741824 }, n = be(18, null, null, 0), n.stateNode = t, n.return = e, e.child = n, Re = e, Me = null, !0) : !1;
    default:
      return !1;
  }
}
function Vo(e) {
  return (e.mode & 1) !== 0 && (e.flags & 128) === 0;
}
function Ho(e) {
  if (te) {
    var t = Me;
    if (t) {
      var n = t;
      if (!lu(e, t)) {
        if (Vo(e)) throw Error(S(418));
        t = $t(n.nextSibling);
        var r = Re;
        t && lu(e, t) ? Yc(r, n) : (e.flags = e.flags & -4097 | 2, te = !1, Re = e);
      }
    } else {
      if (Vo(e)) throw Error(S(418));
      e.flags = e.flags & -4097 | 2, te = !1, Re = e;
    }
  }
}
function iu(e) {
  for (e = e.return; e !== null && e.tag !== 5 && e.tag !== 3 && e.tag !== 13; ) e = e.return;
  Re = e;
}
function Tl(e) {
  if (e !== Re) return !1;
  if (!te) return iu(e), te = !0, !1;
  var t;
  if ((t = e.tag !== 3) && !(t = e.tag !== 5) && (t = e.type, t = t !== "head" && t !== "body" && !Bo(e.type, e.memoizedProps)), t && (t = Me)) {
    if (Vo(e)) throw Zc(), Error(S(418));
    for (; t; ) Yc(e, t), t = $t(t.nextSibling);
  }
  if (iu(e), e.tag === 13) {
    if (e = e.memoizedState, e = e !== null ? e.dehydrated : null, !e) throw Error(S(317));
    e: {
      for (e = e.nextSibling, t = 0; e; ) {
        if (e.nodeType === 8) {
          var n = e.data;
          if (n === "/$") {
            if (t === 0) {
              Me = $t(e.nextSibling);
              break e;
            }
            t--;
          } else n !== "$" && n !== "$!" && n !== "$?" || t++;
        }
        e = e.nextSibling;
      }
      Me = null;
    }
  } else Me = Re ? $t(e.stateNode.nextSibling) : null;
  return !0;
}
function Zc() {
  for (var e = Me; e; ) e = $t(e.nextSibling);
}
function Kn() {
  Me = Re = null, te = !1;
}
function Ls(e) {
  tt === null ? tt = [e] : tt.push(e);
}
var Cm = St.ReactCurrentBatchConfig;
function fr(e, t, n) {
  if (e = n.ref, e !== null && typeof e != "function" && typeof e != "object") {
    if (n._owner) {
      if (n = n._owner, n) {
        if (n.tag !== 1) throw Error(S(309));
        var r = n.stateNode;
      }
      if (!r) throw Error(S(147, e));
      var l = r, i = "" + e;
      return t !== null && t.ref !== null && typeof t.ref == "function" && t.ref._stringRef === i ? t.ref : (t = function(o) {
        var a = l.refs;
        o === null ? delete a[i] : a[i] = o;
      }, t._stringRef = i, t);
    }
    if (typeof e != "string") throw Error(S(284));
    if (!n._owner) throw Error(S(290, e));
  }
  return e;
}
function Nl(e, t) {
  throw e = Object.prototype.toString.call(t), Error(S(31, e === "[object Object]" ? "object with keys {" + Object.keys(t).join(", ") + "}" : e));
}
function ou(e) {
  var t = e._init;
  return t(e._payload);
}
function Jc(e) {
  function t(p, c) {
    if (e) {
      var m = p.deletions;
      m === null ? (p.deletions = [c], p.flags |= 16) : m.push(c);
    }
  }
  function n(p, c) {
    if (!e) return null;
    for (; c !== null; ) t(p, c), c = c.sibling;
    return null;
  }
  function r(p, c) {
    for (p = /* @__PURE__ */ new Map(); c !== null; ) c.key !== null ? p.set(c.key, c) : p.set(c.index, c), c = c.sibling;
    return p;
  }
  function l(p, c) {
    return p = Ht(p, c), p.index = 0, p.sibling = null, p;
  }
  function i(p, c, m) {
    return p.index = m, e ? (m = p.alternate, m !== null ? (m = m.index, m < c ? (p.flags |= 2, c) : m) : (p.flags |= 2, c)) : (p.flags |= 1048576, c);
  }
  function o(p) {
    return e && p.alternate === null && (p.flags |= 2), p;
  }
  function a(p, c, m, _) {
    return c === null || c.tag !== 6 ? (c = co(m, p.mode, _), c.return = p, c) : (c = l(c, m), c.return = p, c);
  }
  function u(p, c, m, _) {
    var E = m.type;
    return E === jn ? v(p, c, m.props.children, _, m.key) : c !== null && (c.elementType === E || typeof E == "object" && E !== null && E.$$typeof === Lt && ou(E) === c.type) ? (_ = l(c, m.props), _.ref = fr(p, c, m), _.return = p, _) : (_ = Ql(m.type, m.key, m.props, null, p.mode, _), _.ref = fr(p, c, m), _.return = p, _);
  }
  function d(p, c, m, _) {
    return c === null || c.tag !== 4 || c.stateNode.containerInfo !== m.containerInfo || c.stateNode.implementation !== m.implementation ? (c = fo(m, p.mode, _), c.return = p, c) : (c = l(c, m.children || []), c.return = p, c);
  }
  function v(p, c, m, _, E) {
    return c === null || c.tag !== 7 ? (c = an(m, p.mode, _, E), c.return = p, c) : (c = l(c, m), c.return = p, c);
  }
  function h(p, c, m) {
    if (typeof c == "string" && c !== "" || typeof c == "number") return c = co("" + c, p.mode, m), c.return = p, c;
    if (typeof c == "object" && c !== null) {
      switch (c.$$typeof) {
        case gl:
          return m = Ql(c.type, c.key, c.props, null, p.mode, m), m.ref = fr(p, null, c), m.return = p, m;
        case Sn:
          return c = fo(c, p.mode, m), c.return = p, c;
        case Lt:
          var _ = c._init;
          return h(p, _(c._payload), m);
      }
      if (yr(c) || sr(c)) return c = an(c, p.mode, m, null), c.return = p, c;
      Nl(p, c);
    }
    return null;
  }
  function g(p, c, m, _) {
    var E = c !== null ? c.key : null;
    if (typeof m == "string" && m !== "" || typeof m == "number") return E !== null ? null : a(p, c, "" + m, _);
    if (typeof m == "object" && m !== null) {
      switch (m.$$typeof) {
        case gl:
          return m.key === E ? u(p, c, m, _) : null;
        case Sn:
          return m.key === E ? d(p, c, m, _) : null;
        case Lt:
          return E = m._init, g(
            p,
            c,
            E(m._payload),
            _
          );
      }
      if (yr(m) || sr(m)) return E !== null ? null : v(p, c, m, _, null);
      Nl(p, m);
    }
    return null;
  }
  function x(p, c, m, _, E) {
    if (typeof _ == "string" && _ !== "" || typeof _ == "number") return p = p.get(m) || null, a(c, p, "" + _, E);
    if (typeof _ == "object" && _ !== null) {
      switch (_.$$typeof) {
        case gl:
          return p = p.get(_.key === null ? m : _.key) || null, u(c, p, _, E);
        case Sn:
          return p = p.get(_.key === null ? m : _.key) || null, d(c, p, _, E);
        case Lt:
          var A = _._init;
          return x(p, c, m, A(_._payload), E);
      }
      if (yr(_) || sr(_)) return p = p.get(m) || null, v(c, p, _, E, null);
      Nl(c, _);
    }
    return null;
  }
  function j(p, c, m, _) {
    for (var E = null, A = null, W = c, F = c = 0, U = null; W !== null && F < m.length; F++) {
      W.index > F ? (U = W, W = null) : U = W.sibling;
      var $ = g(p, W, m[F], _);
      if ($ === null) {
        W === null && (W = U);
        break;
      }
      e && W && $.alternate === null && t(p, W), c = i($, c, F), A === null ? E = $ : A.sibling = $, A = $, W = U;
    }
    if (F === m.length) return n(p, W), te && en(p, F), E;
    if (W === null) {
      for (; F < m.length; F++) W = h(p, m[F], _), W !== null && (c = i(W, c, F), A === null ? E = W : A.sibling = W, A = W);
      return te && en(p, F), E;
    }
    for (W = r(p, W); F < m.length; F++) U = x(W, p, F, m[F], _), U !== null && (e && U.alternate !== null && W.delete(U.key === null ? F : U.key), c = i(U, c, F), A === null ? E = U : A.sibling = U, A = U);
    return e && W.forEach(function(ve) {
      return t(p, ve);
    }), te && en(p, F), E;
  }
  function N(p, c, m, _) {
    var E = sr(m);
    if (typeof E != "function") throw Error(S(150));
    if (m = E.call(m), m == null) throw Error(S(151));
    for (var A = E = null, W = c, F = c = 0, U = null, $ = m.next(); W !== null && !$.done; F++, $ = m.next()) {
      W.index > F ? (U = W, W = null) : U = W.sibling;
      var ve = g(p, W, $.value, _);
      if (ve === null) {
        W === null && (W = U);
        break;
      }
      e && W && ve.alternate === null && t(p, W), c = i(ve, c, F), A === null ? E = ve : A.sibling = ve, A = ve, W = U;
    }
    if ($.done) return n(
      p,
      W
    ), te && en(p, F), E;
    if (W === null) {
      for (; !$.done; F++, $ = m.next()) $ = h(p, $.value, _), $ !== null && (c = i($, c, F), A === null ? E = $ : A.sibling = $, A = $);
      return te && en(p, F), E;
    }
    for (W = r(p, W); !$.done; F++, $ = m.next()) $ = x(W, p, F, $.value, _), $ !== null && (e && $.alternate !== null && W.delete($.key === null ? F : $.key), c = i($, c, F), A === null ? E = $ : A.sibling = $, A = $);
    return e && W.forEach(function(jt) {
      return t(p, jt);
    }), te && en(p, F), E;
  }
  function H(p, c, m, _) {
    if (typeof m == "object" && m !== null && m.type === jn && m.key === null && (m = m.props.children), typeof m == "object" && m !== null) {
      switch (m.$$typeof) {
        case gl:
          e: {
            for (var E = m.key, A = c; A !== null; ) {
              if (A.key === E) {
                if (E = m.type, E === jn) {
                  if (A.tag === 7) {
                    n(p, A.sibling), c = l(A, m.props.children), c.return = p, p = c;
                    break e;
                  }
                } else if (A.elementType === E || typeof E == "object" && E !== null && E.$$typeof === Lt && ou(E) === A.type) {
                  n(p, A.sibling), c = l(A, m.props), c.ref = fr(p, A, m), c.return = p, p = c;
                  break e;
                }
                n(p, A);
                break;
              } else t(p, A);
              A = A.sibling;
            }
            m.type === jn ? (c = an(m.props.children, p.mode, _, m.key), c.return = p, p = c) : (_ = Ql(m.type, m.key, m.props, null, p.mode, _), _.ref = fr(p, c, m), _.return = p, p = _);
          }
          return o(p);
        case Sn:
          e: {
            for (A = m.key; c !== null; ) {
              if (c.key === A) if (c.tag === 4 && c.stateNode.containerInfo === m.containerInfo && c.stateNode.implementation === m.implementation) {
                n(p, c.sibling), c = l(c, m.children || []), c.return = p, p = c;
                break e;
              } else {
                n(p, c);
                break;
              }
              else t(p, c);
              c = c.sibling;
            }
            c = fo(m, p.mode, _), c.return = p, p = c;
          }
          return o(p);
        case Lt:
          return A = m._init, H(p, c, A(m._payload), _);
      }
      if (yr(m)) return j(p, c, m, _);
      if (sr(m)) return N(p, c, m, _);
      Nl(p, m);
    }
    return typeof m == "string" && m !== "" || typeof m == "number" ? (m = "" + m, c !== null && c.tag === 6 ? (n(p, c.sibling), c = l(c, m), c.return = p, p = c) : (n(p, c), c = co(m, p.mode, _), c.return = p, p = c), o(p)) : n(p, c);
  }
  return H;
}
var Vn = Jc(!0), qc = Jc(!1), ai = Xt(null), ui = null, Ln = null, Ws = null;
function Os() {
  Ws = Ln = ui = null;
}
function Ds(e) {
  var t = ai.current;
  q(ai), e._currentValue = t;
}
function Qo(e, t, n) {
  for (; e !== null; ) {
    var r = e.alternate;
    if ((e.childLanes & t) !== t ? (e.childLanes |= t, r !== null && (r.childLanes |= t)) : r !== null && (r.childLanes & t) !== t && (r.childLanes |= t), e === n) break;
    e = e.return;
  }
}
function Rn(e, t) {
  ui = e, Ws = Ln = null, e = e.dependencies, e !== null && e.firstContext !== null && (e.lanes & t && (We = !0), e.firstContext = null);
}
function Xe(e) {
  var t = e._currentValue;
  if (Ws !== e) if (e = { context: e, memoizedValue: t, next: null }, Ln === null) {
    if (ui === null) throw Error(S(308));
    Ln = e, ui.dependencies = { lanes: 0, firstContext: e };
  } else Ln = Ln.next = e;
  return t;
}
var ln = null;
function Fs(e) {
  ln === null ? ln = [e] : ln.push(e);
}
function ed(e, t, n, r) {
  var l = t.interleaved;
  return l === null ? (n.next = n, Fs(t)) : (n.next = l.next, l.next = n), t.interleaved = n, wt(e, r);
}
function wt(e, t) {
  e.lanes |= t;
  var n = e.alternate;
  for (n !== null && (n.lanes |= t), n = e, e = e.return; e !== null; ) e.childLanes |= t, n = e.alternate, n !== null && (n.childLanes |= t), n = e, e = e.return;
  return n.tag === 3 ? n.stateNode : null;
}
var Wt = !1;
function Is(e) {
  e.updateQueue = { baseState: e.memoizedState, firstBaseUpdate: null, lastBaseUpdate: null, shared: { pending: null, interleaved: null, lanes: 0 }, effects: null };
}
function td(e, t) {
  e = e.updateQueue, t.updateQueue === e && (t.updateQueue = { baseState: e.baseState, firstBaseUpdate: e.firstBaseUpdate, lastBaseUpdate: e.lastBaseUpdate, shared: e.shared, effects: e.effects });
}
function yt(e, t) {
  return { eventTime: e, lane: t, tag: 0, payload: null, callback: null, next: null };
}
function Ut(e, t, n) {
  var r = e.updateQueue;
  if (r === null) return null;
  if (r = r.shared, Q & 2) {
    var l = r.pending;
    return l === null ? t.next = t : (t.next = l.next, l.next = t), r.pending = t, wt(e, n);
  }
  return l = r.interleaved, l === null ? (t.next = t, Fs(r)) : (t.next = l.next, l.next = t), r.interleaved = t, wt(e, n);
}
function Bl(e, t, n) {
  if (t = t.updateQueue, t !== null && (t = t.shared, (n & 4194240) !== 0)) {
    var r = t.lanes;
    r &= e.pendingLanes, n |= r, t.lanes = n, _s(e, n);
  }
}
function su(e, t) {
  var n = e.updateQueue, r = e.alternate;
  if (r !== null && (r = r.updateQueue, n === r)) {
    var l = null, i = null;
    if (n = n.firstBaseUpdate, n !== null) {
      do {
        var o = { eventTime: n.eventTime, lane: n.lane, tag: n.tag, payload: n.payload, callback: n.callback, next: null };
        i === null ? l = i = o : i = i.next = o, n = n.next;
      } while (n !== null);
      i === null ? l = i = t : i = i.next = t;
    } else l = i = t;
    n = { baseState: r.baseState, firstBaseUpdate: l, lastBaseUpdate: i, shared: r.shared, effects: r.effects }, e.updateQueue = n;
    return;
  }
  e = n.lastBaseUpdate, e === null ? n.firstBaseUpdate = t : e.next = t, n.lastBaseUpdate = t;
}
function ci(e, t, n, r) {
  var l = e.updateQueue;
  Wt = !1;
  var i = l.firstBaseUpdate, o = l.lastBaseUpdate, a = l.shared.pending;
  if (a !== null) {
    l.shared.pending = null;
    var u = a, d = u.next;
    u.next = null, o === null ? i = d : o.next = d, o = u;
    var v = e.alternate;
    v !== null && (v = v.updateQueue, a = v.lastBaseUpdate, a !== o && (a === null ? v.firstBaseUpdate = d : a.next = d, v.lastBaseUpdate = u));
  }
  if (i !== null) {
    var h = l.baseState;
    o = 0, v = d = u = null, a = i;
    do {
      var g = a.lane, x = a.eventTime;
      if ((r & g) === g) {
        v !== null && (v = v.next = {
          eventTime: x,
          lane: 0,
          tag: a.tag,
          payload: a.payload,
          callback: a.callback,
          next: null
        });
        e: {
          var j = e, N = a;
          switch (g = t, x = n, N.tag) {
            case 1:
              if (j = N.payload, typeof j == "function") {
                h = j.call(x, h, g);
                break e;
              }
              h = j;
              break e;
            case 3:
              j.flags = j.flags & -65537 | 128;
            case 0:
              if (j = N.payload, g = typeof j == "function" ? j.call(x, h, g) : j, g == null) break e;
              h = se({}, h, g);
              break e;
            case 2:
              Wt = !0;
          }
        }
        a.callback !== null && a.lane !== 0 && (e.flags |= 64, g = l.effects, g === null ? l.effects = [a] : g.push(a));
      } else x = { eventTime: x, lane: g, tag: a.tag, payload: a.payload, callback: a.callback, next: null }, v === null ? (d = v = x, u = h) : v = v.next = x, o |= g;
      if (a = a.next, a === null) {
        if (a = l.shared.pending, a === null) break;
        g = a, a = g.next, g.next = null, l.lastBaseUpdate = g, l.shared.pending = null;
      }
    } while (!0);
    if (v === null && (u = h), l.baseState = u, l.firstBaseUpdate = d, l.lastBaseUpdate = v, t = l.shared.interleaved, t !== null) {
      l = t;
      do
        o |= l.lane, l = l.next;
      while (l !== t);
    } else i === null && (l.shared.lanes = 0);
    fn |= o, e.lanes = o, e.memoizedState = h;
  }
}
function au(e, t, n) {
  if (e = t.effects, t.effects = null, e !== null) for (t = 0; t < e.length; t++) {
    var r = e[t], l = r.callback;
    if (l !== null) {
      if (r.callback = null, r = n, typeof l != "function") throw Error(S(191, l));
      l.call(r);
    }
  }
}
var el = {}, ct = Xt(el), Kr = Xt(el), Vr = Xt(el);
function on(e) {
  if (e === el) throw Error(S(174));
  return e;
}
function Ms(e, t) {
  switch (Z(Vr, t), Z(Kr, e), Z(ct, el), e = t.nodeType, e) {
    case 9:
    case 11:
      t = (t = t.documentElement) ? t.namespaceURI : To(null, "");
      break;
    default:
      e = e === 8 ? t.parentNode : t, t = e.namespaceURI || null, e = e.tagName, t = To(t, e);
  }
  q(ct), Z(ct, t);
}
function Hn() {
  q(ct), q(Kr), q(Vr);
}
function nd(e) {
  on(Vr.current);
  var t = on(ct.current), n = To(t, e.type);
  t !== n && (Z(Kr, e), Z(ct, n));
}
function Rs(e) {
  Kr.current === e && (q(ct), q(Kr));
}
var ie = Xt(0);
function di(e) {
  for (var t = e; t !== null; ) {
    if (t.tag === 13) {
      var n = t.memoizedState;
      if (n !== null && (n = n.dehydrated, n === null || n.data === "$?" || n.data === "$!")) return t;
    } else if (t.tag === 19 && t.memoizedProps.revealOrder !== void 0) {
      if (t.flags & 128) return t;
    } else if (t.child !== null) {
      t.child.return = t, t = t.child;
      continue;
    }
    if (t === e) break;
    for (; t.sibling === null; ) {
      if (t.return === null || t.return === e) return null;
      t = t.return;
    }
    t.sibling.return = t.return, t = t.sibling;
  }
  return null;
}
var lo = [];
function Bs() {
  for (var e = 0; e < lo.length; e++) lo[e]._workInProgressVersionPrimary = null;
  lo.length = 0;
}
var $l = St.ReactCurrentDispatcher, io = St.ReactCurrentBatchConfig, dn = 0, oe = null, fe = null, me = null, fi = !1, Nr = !1, Hr = 0, Pm = 0;
function _e() {
  throw Error(S(321));
}
function $s(e, t) {
  if (t === null) return !1;
  for (var n = 0; n < t.length && n < e.length; n++) if (!lt(e[n], t[n])) return !1;
  return !0;
}
function Us(e, t, n, r, l, i) {
  if (dn = i, oe = t, t.memoizedState = null, t.updateQueue = null, t.lanes = 0, $l.current = e === null || e.memoizedState === null ? Om : Dm, e = n(r, l), Nr) {
    i = 0;
    do {
      if (Nr = !1, Hr = 0, 25 <= i) throw Error(S(301));
      i += 1, me = fe = null, t.updateQueue = null, $l.current = Fm, e = n(r, l);
    } while (Nr);
  }
  if ($l.current = pi, t = fe !== null && fe.next !== null, dn = 0, me = fe = oe = null, fi = !1, t) throw Error(S(300));
  return e;
}
function Ks() {
  var e = Hr !== 0;
  return Hr = 0, e;
}
function st() {
  var e = { memoizedState: null, baseState: null, baseQueue: null, queue: null, next: null };
  return me === null ? oe.memoizedState = me = e : me = me.next = e, me;
}
function Ye() {
  if (fe === null) {
    var e = oe.alternate;
    e = e !== null ? e.memoizedState : null;
  } else e = fe.next;
  var t = me === null ? oe.memoizedState : me.next;
  if (t !== null) me = t, fe = e;
  else {
    if (e === null) throw Error(S(310));
    fe = e, e = { memoizedState: fe.memoizedState, baseState: fe.baseState, baseQueue: fe.baseQueue, queue: fe.queue, next: null }, me === null ? oe.memoizedState = me = e : me = me.next = e;
  }
  return me;
}
function Qr(e, t) {
  return typeof t == "function" ? t(e) : t;
}
function oo(e) {
  var t = Ye(), n = t.queue;
  if (n === null) throw Error(S(311));
  n.lastRenderedReducer = e;
  var r = fe, l = r.baseQueue, i = n.pending;
  if (i !== null) {
    if (l !== null) {
      var o = l.next;
      l.next = i.next, i.next = o;
    }
    r.baseQueue = l = i, n.pending = null;
  }
  if (l !== null) {
    i = l.next, r = r.baseState;
    var a = o = null, u = null, d = i;
    do {
      var v = d.lane;
      if ((dn & v) === v) u !== null && (u = u.next = { lane: 0, action: d.action, hasEagerState: d.hasEagerState, eagerState: d.eagerState, next: null }), r = d.hasEagerState ? d.eagerState : e(r, d.action);
      else {
        var h = {
          lane: v,
          action: d.action,
          hasEagerState: d.hasEagerState,
          eagerState: d.eagerState,
          next: null
        };
        u === null ? (a = u = h, o = r) : u = u.next = h, oe.lanes |= v, fn |= v;
      }
      d = d.next;
    } while (d !== null && d !== i);
    u === null ? o = r : u.next = a, lt(r, t.memoizedState) || (We = !0), t.memoizedState = r, t.baseState = o, t.baseQueue = u, n.lastRenderedState = r;
  }
  if (e = n.interleaved, e !== null) {
    l = e;
    do
      i = l.lane, oe.lanes |= i, fn |= i, l = l.next;
    while (l !== e);
  } else l === null && (n.lanes = 0);
  return [t.memoizedState, n.dispatch];
}
function so(e) {
  var t = Ye(), n = t.queue;
  if (n === null) throw Error(S(311));
  n.lastRenderedReducer = e;
  var r = n.dispatch, l = n.pending, i = t.memoizedState;
  if (l !== null) {
    n.pending = null;
    var o = l = l.next;
    do
      i = e(i, o.action), o = o.next;
    while (o !== l);
    lt(i, t.memoizedState) || (We = !0), t.memoizedState = i, t.baseQueue === null && (t.baseState = i), n.lastRenderedState = i;
  }
  return [i, r];
}
function rd() {
}
function ld(e, t) {
  var n = oe, r = Ye(), l = t(), i = !lt(r.memoizedState, l);
  if (i && (r.memoizedState = l, We = !0), r = r.queue, Vs(sd.bind(null, n, r, e), [e]), r.getSnapshot !== t || i || me !== null && me.memoizedState.tag & 1) {
    if (n.flags |= 2048, br(9, od.bind(null, n, r, l, t), void 0, null), ge === null) throw Error(S(349));
    dn & 30 || id(n, t, l);
  }
  return l;
}
function id(e, t, n) {
  e.flags |= 16384, e = { getSnapshot: t, value: n }, t = oe.updateQueue, t === null ? (t = { lastEffect: null, stores: null }, oe.updateQueue = t, t.stores = [e]) : (n = t.stores, n === null ? t.stores = [e] : n.push(e));
}
function od(e, t, n, r) {
  t.value = n, t.getSnapshot = r, ad(t) && ud(e);
}
function sd(e, t, n) {
  return n(function() {
    ad(t) && ud(e);
  });
}
function ad(e) {
  var t = e.getSnapshot;
  e = e.value;
  try {
    var n = t();
    return !lt(e, n);
  } catch {
    return !0;
  }
}
function ud(e) {
  var t = wt(e, 1);
  t !== null && rt(t, e, 1, -1);
}
function uu(e) {
  var t = st();
  return typeof e == "function" && (e = e()), t.memoizedState = t.baseState = e, e = { pending: null, interleaved: null, lanes: 0, dispatch: null, lastRenderedReducer: Qr, lastRenderedState: e }, t.queue = e, e = e.dispatch = Wm.bind(null, oe, e), [t.memoizedState, e];
}
function br(e, t, n, r) {
  return e = { tag: e, create: t, destroy: n, deps: r, next: null }, t = oe.updateQueue, t === null ? (t = { lastEffect: null, stores: null }, oe.updateQueue = t, t.lastEffect = e.next = e) : (n = t.lastEffect, n === null ? t.lastEffect = e.next = e : (r = n.next, n.next = e, e.next = r, t.lastEffect = e)), e;
}
function cd() {
  return Ye().memoizedState;
}
function Ul(e, t, n, r) {
  var l = st();
  oe.flags |= e, l.memoizedState = br(1 | t, n, void 0, r === void 0 ? null : r);
}
function Ti(e, t, n, r) {
  var l = Ye();
  r = r === void 0 ? null : r;
  var i = void 0;
  if (fe !== null) {
    var o = fe.memoizedState;
    if (i = o.destroy, r !== null && $s(r, o.deps)) {
      l.memoizedState = br(t, n, i, r);
      return;
    }
  }
  oe.flags |= e, l.memoizedState = br(1 | t, n, i, r);
}
function cu(e, t) {
  return Ul(8390656, 8, e, t);
}
function Vs(e, t) {
  return Ti(2048, 8, e, t);
}
function dd(e, t) {
  return Ti(4, 2, e, t);
}
function fd(e, t) {
  return Ti(4, 4, e, t);
}
function pd(e, t) {
  if (typeof t == "function") return e = e(), t(e), function() {
    t(null);
  };
  if (t != null) return e = e(), t.current = e, function() {
    t.current = null;
  };
}
function md(e, t, n) {
  return n = n != null ? n.concat([e]) : null, Ti(4, 4, pd.bind(null, t, e), n);
}
function Hs() {
}
function hd(e, t) {
  var n = Ye();
  t = t === void 0 ? null : t;
  var r = n.memoizedState;
  return r !== null && t !== null && $s(t, r[1]) ? r[0] : (n.memoizedState = [e, t], e);
}
function gd(e, t) {
  var n = Ye();
  t = t === void 0 ? null : t;
  var r = n.memoizedState;
  return r !== null && t !== null && $s(t, r[1]) ? r[0] : (e = e(), n.memoizedState = [e, t], e);
}
function vd(e, t, n) {
  return dn & 21 ? (lt(n, t) || (n = _c(), oe.lanes |= n, fn |= n, e.baseState = !0), t) : (e.baseState && (e.baseState = !1, We = !0), e.memoizedState = n);
}
function Am(e, t) {
  var n = X;
  X = n !== 0 && 4 > n ? n : 4, e(!0);
  var r = io.transition;
  io.transition = {};
  try {
    e(!1), t();
  } finally {
    X = n, io.transition = r;
  }
}
function yd() {
  return Ye().memoizedState;
}
function Lm(e, t, n) {
  var r = Vt(e);
  if (n = { lane: r, action: n, hasEagerState: !1, eagerState: null, next: null }, xd(e)) kd(t, n);
  else if (n = ed(e, t, n, r), n !== null) {
    var l = Ne();
    rt(n, e, r, l), wd(n, t, r);
  }
}
function Wm(e, t, n) {
  var r = Vt(e), l = { lane: r, action: n, hasEagerState: !1, eagerState: null, next: null };
  if (xd(e)) kd(t, l);
  else {
    var i = e.alternate;
    if (e.lanes === 0 && (i === null || i.lanes === 0) && (i = t.lastRenderedReducer, i !== null)) try {
      var o = t.lastRenderedState, a = i(o, n);
      if (l.hasEagerState = !0, l.eagerState = a, lt(a, o)) {
        var u = t.interleaved;
        u === null ? (l.next = l, Fs(t)) : (l.next = u.next, u.next = l), t.interleaved = l;
        return;
      }
    } catch {
    } finally {
    }
    n = ed(e, t, l, r), n !== null && (l = Ne(), rt(n, e, r, l), wd(n, t, r));
  }
}
function xd(e) {
  var t = e.alternate;
  return e === oe || t !== null && t === oe;
}
function kd(e, t) {
  Nr = fi = !0;
  var n = e.pending;
  n === null ? t.next = t : (t.next = n.next, n.next = t), e.pending = t;
}
function wd(e, t, n) {
  if (n & 4194240) {
    var r = t.lanes;
    r &= e.pendingLanes, n |= r, t.lanes = n, _s(e, n);
  }
}
var pi = { readContext: Xe, useCallback: _e, useContext: _e, useEffect: _e, useImperativeHandle: _e, useInsertionEffect: _e, useLayoutEffect: _e, useMemo: _e, useReducer: _e, useRef: _e, useState: _e, useDebugValue: _e, useDeferredValue: _e, useTransition: _e, useMutableSource: _e, useSyncExternalStore: _e, useId: _e, unstable_isNewReconciler: !1 }, Om = { readContext: Xe, useCallback: function(e, t) {
  return st().memoizedState = [e, t === void 0 ? null : t], e;
}, useContext: Xe, useEffect: cu, useImperativeHandle: function(e, t, n) {
  return n = n != null ? n.concat([e]) : null, Ul(
    4194308,
    4,
    pd.bind(null, t, e),
    n
  );
}, useLayoutEffect: function(e, t) {
  return Ul(4194308, 4, e, t);
}, useInsertionEffect: function(e, t) {
  return Ul(4, 2, e, t);
}, useMemo: function(e, t) {
  var n = st();
  return t = t === void 0 ? null : t, e = e(), n.memoizedState = [e, t], e;
}, useReducer: function(e, t, n) {
  var r = st();
  return t = n !== void 0 ? n(t) : t, r.memoizedState = r.baseState = t, e = { pending: null, interleaved: null, lanes: 0, dispatch: null, lastRenderedReducer: e, lastRenderedState: t }, r.queue = e, e = e.dispatch = Lm.bind(null, oe, e), [r.memoizedState, e];
}, useRef: function(e) {
  var t = st();
  return e = { current: e }, t.memoizedState = e;
}, useState: uu, useDebugValue: Hs, useDeferredValue: function(e) {
  return st().memoizedState = e;
}, useTransition: function() {
  var e = uu(!1), t = e[0];
  return e = Am.bind(null, e[1]), st().memoizedState = e, [t, e];
}, useMutableSource: function() {
}, useSyncExternalStore: function(e, t, n) {
  var r = oe, l = st();
  if (te) {
    if (n === void 0) throw Error(S(407));
    n = n();
  } else {
    if (n = t(), ge === null) throw Error(S(349));
    dn & 30 || id(r, t, n);
  }
  l.memoizedState = n;
  var i = { value: n, getSnapshot: t };
  return l.queue = i, cu(sd.bind(
    null,
    r,
    i,
    e
  ), [e]), r.flags |= 2048, br(9, od.bind(null, r, i, n, t), void 0, null), n;
}, useId: function() {
  var e = st(), t = ge.identifierPrefix;
  if (te) {
    var n = vt, r = gt;
    n = (r & ~(1 << 32 - nt(r) - 1)).toString(32) + n, t = ":" + t + "R" + n, n = Hr++, 0 < n && (t += "H" + n.toString(32)), t += ":";
  } else n = Pm++, t = ":" + t + "r" + n.toString(32) + ":";
  return e.memoizedState = t;
}, unstable_isNewReconciler: !1 }, Dm = {
  readContext: Xe,
  useCallback: hd,
  useContext: Xe,
  useEffect: Vs,
  useImperativeHandle: md,
  useInsertionEffect: dd,
  useLayoutEffect: fd,
  useMemo: gd,
  useReducer: oo,
  useRef: cd,
  useState: function() {
    return oo(Qr);
  },
  useDebugValue: Hs,
  useDeferredValue: function(e) {
    var t = Ye();
    return vd(t, fe.memoizedState, e);
  },
  useTransition: function() {
    var e = oo(Qr)[0], t = Ye().memoizedState;
    return [e, t];
  },
  useMutableSource: rd,
  useSyncExternalStore: ld,
  useId: yd,
  unstable_isNewReconciler: !1
}, Fm = { readContext: Xe, useCallback: hd, useContext: Xe, useEffect: Vs, useImperativeHandle: md, useInsertionEffect: dd, useLayoutEffect: fd, useMemo: gd, useReducer: so, useRef: cd, useState: function() {
  return so(Qr);
}, useDebugValue: Hs, useDeferredValue: function(e) {
  var t = Ye();
  return fe === null ? t.memoizedState = e : vd(t, fe.memoizedState, e);
}, useTransition: function() {
  var e = so(Qr)[0], t = Ye().memoizedState;
  return [e, t];
}, useMutableSource: rd, useSyncExternalStore: ld, useId: yd, unstable_isNewReconciler: !1 };
function qe(e, t) {
  if (e && e.defaultProps) {
    t = se({}, t), e = e.defaultProps;
    for (var n in e) t[n] === void 0 && (t[n] = e[n]);
    return t;
  }
  return t;
}
function bo(e, t, n, r) {
  t = e.memoizedState, n = n(r, t), n = n == null ? t : se({}, t, n), e.memoizedState = n, e.lanes === 0 && (e.updateQueue.baseState = n);
}
var Ni = { isMounted: function(e) {
  return (e = e._reactInternals) ? hn(e) === e : !1;
}, enqueueSetState: function(e, t, n) {
  e = e._reactInternals;
  var r = Ne(), l = Vt(e), i = yt(r, l);
  i.payload = t, n != null && (i.callback = n), t = Ut(e, i, l), t !== null && (rt(t, e, l, r), Bl(t, e, l));
}, enqueueReplaceState: function(e, t, n) {
  e = e._reactInternals;
  var r = Ne(), l = Vt(e), i = yt(r, l);
  i.tag = 1, i.payload = t, n != null && (i.callback = n), t = Ut(e, i, l), t !== null && (rt(t, e, l, r), Bl(t, e, l));
}, enqueueForceUpdate: function(e, t) {
  e = e._reactInternals;
  var n = Ne(), r = Vt(e), l = yt(n, r);
  l.tag = 2, t != null && (l.callback = t), t = Ut(e, l, r), t !== null && (rt(t, e, r, n), Bl(t, e, r));
} };
function du(e, t, n, r, l, i, o) {
  return e = e.stateNode, typeof e.shouldComponentUpdate == "function" ? e.shouldComponentUpdate(r, i, o) : t.prototype && t.prototype.isPureReactComponent ? !Rr(n, r) || !Rr(l, i) : !0;
}
function _d(e, t, n) {
  var r = !1, l = bt, i = t.contextType;
  return typeof i == "object" && i !== null ? i = Xe(i) : (l = De(t) ? un : Ee.current, r = t.contextTypes, i = (r = r != null) ? Un(e, l) : bt), t = new t(n, i), e.memoizedState = t.state !== null && t.state !== void 0 ? t.state : null, t.updater = Ni, e.stateNode = t, t._reactInternals = e, r && (e = e.stateNode, e.__reactInternalMemoizedUnmaskedChildContext = l, e.__reactInternalMemoizedMaskedChildContext = i), t;
}
function fu(e, t, n, r) {
  e = t.state, typeof t.componentWillReceiveProps == "function" && t.componentWillReceiveProps(n, r), typeof t.UNSAFE_componentWillReceiveProps == "function" && t.UNSAFE_componentWillReceiveProps(n, r), t.state !== e && Ni.enqueueReplaceState(t, t.state, null);
}
function Go(e, t, n, r) {
  var l = e.stateNode;
  l.props = n, l.state = e.memoizedState, l.refs = {}, Is(e);
  var i = t.contextType;
  typeof i == "object" && i !== null ? l.context = Xe(i) : (i = De(t) ? un : Ee.current, l.context = Un(e, i)), l.state = e.memoizedState, i = t.getDerivedStateFromProps, typeof i == "function" && (bo(e, t, i, n), l.state = e.memoizedState), typeof t.getDerivedStateFromProps == "function" || typeof l.getSnapshotBeforeUpdate == "function" || typeof l.UNSAFE_componentWillMount != "function" && typeof l.componentWillMount != "function" || (t = l.state, typeof l.componentWillMount == "function" && l.componentWillMount(), typeof l.UNSAFE_componentWillMount == "function" && l.UNSAFE_componentWillMount(), t !== l.state && Ni.enqueueReplaceState(l, l.state, null), ci(e, n, l, r), l.state = e.memoizedState), typeof l.componentDidMount == "function" && (e.flags |= 4194308);
}
function Qn(e, t) {
  try {
    var n = "", r = t;
    do
      n += cp(r), r = r.return;
    while (r);
    var l = n;
  } catch (i) {
    l = `
Error generating stack: ` + i.message + `
` + i.stack;
  }
  return { value: e, source: t, stack: l, digest: null };
}
function ao(e, t, n) {
  return { value: e, source: null, stack: n ?? null, digest: t ?? null };
}
function Xo(e, t) {
  try {
    console.error(t.value);
  } catch (n) {
    setTimeout(function() {
      throw n;
    });
  }
}
var Im = typeof WeakMap == "function" ? WeakMap : Map;
function Sd(e, t, n) {
  n = yt(-1, n), n.tag = 3, n.payload = { element: null };
  var r = t.value;
  return n.callback = function() {
    hi || (hi = !0, is = r), Xo(e, t);
  }, n;
}
function jd(e, t, n) {
  n = yt(-1, n), n.tag = 3;
  var r = e.type.getDerivedStateFromError;
  if (typeof r == "function") {
    var l = t.value;
    n.payload = function() {
      return r(l);
    }, n.callback = function() {
      Xo(e, t);
    };
  }
  var i = e.stateNode;
  return i !== null && typeof i.componentDidCatch == "function" && (n.callback = function() {
    Xo(e, t), typeof r != "function" && (Kt === null ? Kt = /* @__PURE__ */ new Set([this]) : Kt.add(this));
    var o = t.stack;
    this.componentDidCatch(t.value, { componentStack: o !== null ? o : "" });
  }), n;
}
function pu(e, t, n) {
  var r = e.pingCache;
  if (r === null) {
    r = e.pingCache = new Im();
    var l = /* @__PURE__ */ new Set();
    r.set(t, l);
  } else l = r.get(t), l === void 0 && (l = /* @__PURE__ */ new Set(), r.set(t, l));
  l.has(n) || (l.add(n), e = Zm.bind(null, e, t, n), t.then(e, e));
}
function mu(e) {
  do {
    var t;
    if ((t = e.tag === 13) && (t = e.memoizedState, t = t !== null ? t.dehydrated !== null : !0), t) return e;
    e = e.return;
  } while (e !== null);
  return null;
}
function hu(e, t, n, r, l) {
  return e.mode & 1 ? (e.flags |= 65536, e.lanes = l, e) : (e === t ? e.flags |= 65536 : (e.flags |= 128, n.flags |= 131072, n.flags &= -52805, n.tag === 1 && (n.alternate === null ? n.tag = 17 : (t = yt(-1, 1), t.tag = 2, Ut(n, t, 1))), n.lanes |= 1), e);
}
var Mm = St.ReactCurrentOwner, We = !1;
function Te(e, t, n, r) {
  t.child = e === null ? qc(t, null, n, r) : Vn(t, e.child, n, r);
}
function gu(e, t, n, r, l) {
  n = n.render;
  var i = t.ref;
  return Rn(t, l), r = Us(e, t, n, r, i, l), n = Ks(), e !== null && !We ? (t.updateQueue = e.updateQueue, t.flags &= -2053, e.lanes &= ~l, _t(e, t, l)) : (te && n && Ps(t), t.flags |= 1, Te(e, t, r, l), t.child);
}
function vu(e, t, n, r, l) {
  if (e === null) {
    var i = n.type;
    return typeof i == "function" && !qs(i) && i.defaultProps === void 0 && n.compare === null && n.defaultProps === void 0 ? (t.tag = 15, t.type = i, Ed(e, t, i, r, l)) : (e = Ql(n.type, null, r, t, t.mode, l), e.ref = t.ref, e.return = t, t.child = e);
  }
  if (i = e.child, !(e.lanes & l)) {
    var o = i.memoizedProps;
    if (n = n.compare, n = n !== null ? n : Rr, n(o, r) && e.ref === t.ref) return _t(e, t, l);
  }
  return t.flags |= 1, e = Ht(i, r), e.ref = t.ref, e.return = t, t.child = e;
}
function Ed(e, t, n, r, l) {
  if (e !== null) {
    var i = e.memoizedProps;
    if (Rr(i, r) && e.ref === t.ref) if (We = !1, t.pendingProps = r = i, (e.lanes & l) !== 0) e.flags & 131072 && (We = !0);
    else return t.lanes = e.lanes, _t(e, t, l);
  }
  return Yo(e, t, n, r, l);
}
function Td(e, t, n) {
  var r = t.pendingProps, l = r.children, i = e !== null ? e.memoizedState : null;
  if (r.mode === "hidden") if (!(t.mode & 1)) t.memoizedState = { baseLanes: 0, cachePool: null, transitions: null }, Z(On, Ie), Ie |= n;
  else {
    if (!(n & 1073741824)) return e = i !== null ? i.baseLanes | n : n, t.lanes = t.childLanes = 1073741824, t.memoizedState = { baseLanes: e, cachePool: null, transitions: null }, t.updateQueue = null, Z(On, Ie), Ie |= e, null;
    t.memoizedState = { baseLanes: 0, cachePool: null, transitions: null }, r = i !== null ? i.baseLanes : n, Z(On, Ie), Ie |= r;
  }
  else i !== null ? (r = i.baseLanes | n, t.memoizedState = null) : r = n, Z(On, Ie), Ie |= r;
  return Te(e, t, l, n), t.child;
}
function Nd(e, t) {
  var n = t.ref;
  (e === null && n !== null || e !== null && e.ref !== n) && (t.flags |= 512, t.flags |= 2097152);
}
function Yo(e, t, n, r, l) {
  var i = De(n) ? un : Ee.current;
  return i = Un(t, i), Rn(t, l), n = Us(e, t, n, r, i, l), r = Ks(), e !== null && !We ? (t.updateQueue = e.updateQueue, t.flags &= -2053, e.lanes &= ~l, _t(e, t, l)) : (te && r && Ps(t), t.flags |= 1, Te(e, t, n, l), t.child);
}
function yu(e, t, n, r, l) {
  if (De(n)) {
    var i = !0;
    ii(t);
  } else i = !1;
  if (Rn(t, l), t.stateNode === null) Kl(e, t), _d(t, n, r), Go(t, n, r, l), r = !0;
  else if (e === null) {
    var o = t.stateNode, a = t.memoizedProps;
    o.props = a;
    var u = o.context, d = n.contextType;
    typeof d == "object" && d !== null ? d = Xe(d) : (d = De(n) ? un : Ee.current, d = Un(t, d));
    var v = n.getDerivedStateFromProps, h = typeof v == "function" || typeof o.getSnapshotBeforeUpdate == "function";
    h || typeof o.UNSAFE_componentWillReceiveProps != "function" && typeof o.componentWillReceiveProps != "function" || (a !== r || u !== d) && fu(t, o, r, d), Wt = !1;
    var g = t.memoizedState;
    o.state = g, ci(t, r, o, l), u = t.memoizedState, a !== r || g !== u || Oe.current || Wt ? (typeof v == "function" && (bo(t, n, v, r), u = t.memoizedState), (a = Wt || du(t, n, a, r, g, u, d)) ? (h || typeof o.UNSAFE_componentWillMount != "function" && typeof o.componentWillMount != "function" || (typeof o.componentWillMount == "function" && o.componentWillMount(), typeof o.UNSAFE_componentWillMount == "function" && o.UNSAFE_componentWillMount()), typeof o.componentDidMount == "function" && (t.flags |= 4194308)) : (typeof o.componentDidMount == "function" && (t.flags |= 4194308), t.memoizedProps = r, t.memoizedState = u), o.props = r, o.state = u, o.context = d, r = a) : (typeof o.componentDidMount == "function" && (t.flags |= 4194308), r = !1);
  } else {
    o = t.stateNode, td(e, t), a = t.memoizedProps, d = t.type === t.elementType ? a : qe(t.type, a), o.props = d, h = t.pendingProps, g = o.context, u = n.contextType, typeof u == "object" && u !== null ? u = Xe(u) : (u = De(n) ? un : Ee.current, u = Un(t, u));
    var x = n.getDerivedStateFromProps;
    (v = typeof x == "function" || typeof o.getSnapshotBeforeUpdate == "function") || typeof o.UNSAFE_componentWillReceiveProps != "function" && typeof o.componentWillReceiveProps != "function" || (a !== h || g !== u) && fu(t, o, r, u), Wt = !1, g = t.memoizedState, o.state = g, ci(t, r, o, l);
    var j = t.memoizedState;
    a !== h || g !== j || Oe.current || Wt ? (typeof x == "function" && (bo(t, n, x, r), j = t.memoizedState), (d = Wt || du(t, n, d, r, g, j, u) || !1) ? (v || typeof o.UNSAFE_componentWillUpdate != "function" && typeof o.componentWillUpdate != "function" || (typeof o.componentWillUpdate == "function" && o.componentWillUpdate(r, j, u), typeof o.UNSAFE_componentWillUpdate == "function" && o.UNSAFE_componentWillUpdate(r, j, u)), typeof o.componentDidUpdate == "function" && (t.flags |= 4), typeof o.getSnapshotBeforeUpdate == "function" && (t.flags |= 1024)) : (typeof o.componentDidUpdate != "function" || a === e.memoizedProps && g === e.memoizedState || (t.flags |= 4), typeof o.getSnapshotBeforeUpdate != "function" || a === e.memoizedProps && g === e.memoizedState || (t.flags |= 1024), t.memoizedProps = r, t.memoizedState = j), o.props = r, o.state = j, o.context = u, r = d) : (typeof o.componentDidUpdate != "function" || a === e.memoizedProps && g === e.memoizedState || (t.flags |= 4), typeof o.getSnapshotBeforeUpdate != "function" || a === e.memoizedProps && g === e.memoizedState || (t.flags |= 1024), r = !1);
  }
  return Zo(e, t, n, r, i, l);
}
function Zo(e, t, n, r, l, i) {
  Nd(e, t);
  var o = (t.flags & 128) !== 0;
  if (!r && !o) return l && ru(t, n, !1), _t(e, t, i);
  r = t.stateNode, Mm.current = t;
  var a = o && typeof n.getDerivedStateFromError != "function" ? null : r.render();
  return t.flags |= 1, e !== null && o ? (t.child = Vn(t, e.child, null, i), t.child = Vn(t, null, a, i)) : Te(e, t, a, i), t.memoizedState = r.state, l && ru(t, n, !0), t.child;
}
function zd(e) {
  var t = e.stateNode;
  t.pendingContext ? nu(e, t.pendingContext, t.pendingContext !== t.context) : t.context && nu(e, t.context, !1), Ms(e, t.containerInfo);
}
function xu(e, t, n, r, l) {
  return Kn(), Ls(l), t.flags |= 256, Te(e, t, n, r), t.child;
}
var Jo = { dehydrated: null, treeContext: null, retryLane: 0 };
function qo(e) {
  return { baseLanes: e, cachePool: null, transitions: null };
}
function Cd(e, t, n) {
  var r = t.pendingProps, l = ie.current, i = !1, o = (t.flags & 128) !== 0, a;
  if ((a = o) || (a = e !== null && e.memoizedState === null ? !1 : (l & 2) !== 0), a ? (i = !0, t.flags &= -129) : (e === null || e.memoizedState !== null) && (l |= 1), Z(ie, l & 1), e === null)
    return Ho(t), e = t.memoizedState, e !== null && (e = e.dehydrated, e !== null) ? (t.mode & 1 ? e.data === "$!" ? t.lanes = 8 : t.lanes = 1073741824 : t.lanes = 1, null) : (o = r.children, e = r.fallback, i ? (r = t.mode, i = t.child, o = { mode: "hidden", children: o }, !(r & 1) && i !== null ? (i.childLanes = 0, i.pendingProps = o) : i = Pi(o, r, 0, null), e = an(e, r, n, null), i.return = t, e.return = t, i.sibling = e, t.child = i, t.child.memoizedState = qo(n), t.memoizedState = Jo, e) : Qs(t, o));
  if (l = e.memoizedState, l !== null && (a = l.dehydrated, a !== null)) return Rm(e, t, o, r, a, l, n);
  if (i) {
    i = r.fallback, o = t.mode, l = e.child, a = l.sibling;
    var u = { mode: "hidden", children: r.children };
    return !(o & 1) && t.child !== l ? (r = t.child, r.childLanes = 0, r.pendingProps = u, t.deletions = null) : (r = Ht(l, u), r.subtreeFlags = l.subtreeFlags & 14680064), a !== null ? i = Ht(a, i) : (i = an(i, o, n, null), i.flags |= 2), i.return = t, r.return = t, r.sibling = i, t.child = r, r = i, i = t.child, o = e.child.memoizedState, o = o === null ? qo(n) : { baseLanes: o.baseLanes | n, cachePool: null, transitions: o.transitions }, i.memoizedState = o, i.childLanes = e.childLanes & ~n, t.memoizedState = Jo, r;
  }
  return i = e.child, e = i.sibling, r = Ht(i, { mode: "visible", children: r.children }), !(t.mode & 1) && (r.lanes = n), r.return = t, r.sibling = null, e !== null && (n = t.deletions, n === null ? (t.deletions = [e], t.flags |= 16) : n.push(e)), t.child = r, t.memoizedState = null, r;
}
function Qs(e, t) {
  return t = Pi({ mode: "visible", children: t }, e.mode, 0, null), t.return = e, e.child = t;
}
function zl(e, t, n, r) {
  return r !== null && Ls(r), Vn(t, e.child, null, n), e = Qs(t, t.pendingProps.children), e.flags |= 2, t.memoizedState = null, e;
}
function Rm(e, t, n, r, l, i, o) {
  if (n)
    return t.flags & 256 ? (t.flags &= -257, r = ao(Error(S(422))), zl(e, t, o, r)) : t.memoizedState !== null ? (t.child = e.child, t.flags |= 128, null) : (i = r.fallback, l = t.mode, r = Pi({ mode: "visible", children: r.children }, l, 0, null), i = an(i, l, o, null), i.flags |= 2, r.return = t, i.return = t, r.sibling = i, t.child = r, t.mode & 1 && Vn(t, e.child, null, o), t.child.memoizedState = qo(o), t.memoizedState = Jo, i);
  if (!(t.mode & 1)) return zl(e, t, o, null);
  if (l.data === "$!") {
    if (r = l.nextSibling && l.nextSibling.dataset, r) var a = r.dgst;
    return r = a, i = Error(S(419)), r = ao(i, r, void 0), zl(e, t, o, r);
  }
  if (a = (o & e.childLanes) !== 0, We || a) {
    if (r = ge, r !== null) {
      switch (o & -o) {
        case 4:
          l = 2;
          break;
        case 16:
          l = 8;
          break;
        case 64:
        case 128:
        case 256:
        case 512:
        case 1024:
        case 2048:
        case 4096:
        case 8192:
        case 16384:
        case 32768:
        case 65536:
        case 131072:
        case 262144:
        case 524288:
        case 1048576:
        case 2097152:
        case 4194304:
        case 8388608:
        case 16777216:
        case 33554432:
        case 67108864:
          l = 32;
          break;
        case 536870912:
          l = 268435456;
          break;
        default:
          l = 0;
      }
      l = l & (r.suspendedLanes | o) ? 0 : l, l !== 0 && l !== i.retryLane && (i.retryLane = l, wt(e, l), rt(r, e, l, -1));
    }
    return Js(), r = ao(Error(S(421))), zl(e, t, o, r);
  }
  return l.data === "$?" ? (t.flags |= 128, t.child = e.child, t = Jm.bind(null, e), l._reactRetry = t, null) : (e = i.treeContext, Me = $t(l.nextSibling), Re = t, te = !0, tt = null, e !== null && (He[Qe++] = gt, He[Qe++] = vt, He[Qe++] = cn, gt = e.id, vt = e.overflow, cn = t), t = Qs(t, r.children), t.flags |= 4096, t);
}
function ku(e, t, n) {
  e.lanes |= t;
  var r = e.alternate;
  r !== null && (r.lanes |= t), Qo(e.return, t, n);
}
function uo(e, t, n, r, l) {
  var i = e.memoizedState;
  i === null ? e.memoizedState = { isBackwards: t, rendering: null, renderingStartTime: 0, last: r, tail: n, tailMode: l } : (i.isBackwards = t, i.rendering = null, i.renderingStartTime = 0, i.last = r, i.tail = n, i.tailMode = l);
}
function Pd(e, t, n) {
  var r = t.pendingProps, l = r.revealOrder, i = r.tail;
  if (Te(e, t, r.children, n), r = ie.current, r & 2) r = r & 1 | 2, t.flags |= 128;
  else {
    if (e !== null && e.flags & 128) e: for (e = t.child; e !== null; ) {
      if (e.tag === 13) e.memoizedState !== null && ku(e, n, t);
      else if (e.tag === 19) ku(e, n, t);
      else if (e.child !== null) {
        e.child.return = e, e = e.child;
        continue;
      }
      if (e === t) break e;
      for (; e.sibling === null; ) {
        if (e.return === null || e.return === t) break e;
        e = e.return;
      }
      e.sibling.return = e.return, e = e.sibling;
    }
    r &= 1;
  }
  if (Z(ie, r), !(t.mode & 1)) t.memoizedState = null;
  else switch (l) {
    case "forwards":
      for (n = t.child, l = null; n !== null; ) e = n.alternate, e !== null && di(e) === null && (l = n), n = n.sibling;
      n = l, n === null ? (l = t.child, t.child = null) : (l = n.sibling, n.sibling = null), uo(t, !1, l, n, i);
      break;
    case "backwards":
      for (n = null, l = t.child, t.child = null; l !== null; ) {
        if (e = l.alternate, e !== null && di(e) === null) {
          t.child = l;
          break;
        }
        e = l.sibling, l.sibling = n, n = l, l = e;
      }
      uo(t, !0, n, null, i);
      break;
    case "together":
      uo(t, !1, null, null, void 0);
      break;
    default:
      t.memoizedState = null;
  }
  return t.child;
}
function Kl(e, t) {
  !(t.mode & 1) && e !== null && (e.alternate = null, t.alternate = null, t.flags |= 2);
}
function _t(e, t, n) {
  if (e !== null && (t.dependencies = e.dependencies), fn |= t.lanes, !(n & t.childLanes)) return null;
  if (e !== null && t.child !== e.child) throw Error(S(153));
  if (t.child !== null) {
    for (e = t.child, n = Ht(e, e.pendingProps), t.child = n, n.return = t; e.sibling !== null; ) e = e.sibling, n = n.sibling = Ht(e, e.pendingProps), n.return = t;
    n.sibling = null;
  }
  return t.child;
}
function Bm(e, t, n) {
  switch (t.tag) {
    case 3:
      zd(t), Kn();
      break;
    case 5:
      nd(t);
      break;
    case 1:
      De(t.type) && ii(t);
      break;
    case 4:
      Ms(t, t.stateNode.containerInfo);
      break;
    case 10:
      var r = t.type._context, l = t.memoizedProps.value;
      Z(ai, r._currentValue), r._currentValue = l;
      break;
    case 13:
      if (r = t.memoizedState, r !== null)
        return r.dehydrated !== null ? (Z(ie, ie.current & 1), t.flags |= 128, null) : n & t.child.childLanes ? Cd(e, t, n) : (Z(ie, ie.current & 1), e = _t(e, t, n), e !== null ? e.sibling : null);
      Z(ie, ie.current & 1);
      break;
    case 19:
      if (r = (n & t.childLanes) !== 0, e.flags & 128) {
        if (r) return Pd(e, t, n);
        t.flags |= 128;
      }
      if (l = t.memoizedState, l !== null && (l.rendering = null, l.tail = null, l.lastEffect = null), Z(ie, ie.current), r) break;
      return null;
    case 22:
    case 23:
      return t.lanes = 0, Td(e, t, n);
  }
  return _t(e, t, n);
}
var Ad, es, Ld, Wd;
Ad = function(e, t) {
  for (var n = t.child; n !== null; ) {
    if (n.tag === 5 || n.tag === 6) e.appendChild(n.stateNode);
    else if (n.tag !== 4 && n.child !== null) {
      n.child.return = n, n = n.child;
      continue;
    }
    if (n === t) break;
    for (; n.sibling === null; ) {
      if (n.return === null || n.return === t) return;
      n = n.return;
    }
    n.sibling.return = n.return, n = n.sibling;
  }
};
es = function() {
};
Ld = function(e, t, n, r) {
  var l = e.memoizedProps;
  if (l !== r) {
    e = t.stateNode, on(ct.current);
    var i = null;
    switch (n) {
      case "input":
        l = _o(e, l), r = _o(e, r), i = [];
        break;
      case "select":
        l = se({}, l, { value: void 0 }), r = se({}, r, { value: void 0 }), i = [];
        break;
      case "textarea":
        l = Eo(e, l), r = Eo(e, r), i = [];
        break;
      default:
        typeof l.onClick != "function" && typeof r.onClick == "function" && (e.onclick = ri);
    }
    No(n, r);
    var o;
    n = null;
    for (d in l) if (!r.hasOwnProperty(d) && l.hasOwnProperty(d) && l[d] != null) if (d === "style") {
      var a = l[d];
      for (o in a) a.hasOwnProperty(o) && (n || (n = {}), n[o] = "");
    } else d !== "dangerouslySetInnerHTML" && d !== "children" && d !== "suppressContentEditableWarning" && d !== "suppressHydrationWarning" && d !== "autoFocus" && (Lr.hasOwnProperty(d) ? i || (i = []) : (i = i || []).push(d, null));
    for (d in r) {
      var u = r[d];
      if (a = l != null ? l[d] : void 0, r.hasOwnProperty(d) && u !== a && (u != null || a != null)) if (d === "style") if (a) {
        for (o in a) !a.hasOwnProperty(o) || u && u.hasOwnProperty(o) || (n || (n = {}), n[o] = "");
        for (o in u) u.hasOwnProperty(o) && a[o] !== u[o] && (n || (n = {}), n[o] = u[o]);
      } else n || (i || (i = []), i.push(
        d,
        n
      )), n = u;
      else d === "dangerouslySetInnerHTML" ? (u = u ? u.__html : void 0, a = a ? a.__html : void 0, u != null && a !== u && (i = i || []).push(d, u)) : d === "children" ? typeof u != "string" && typeof u != "number" || (i = i || []).push(d, "" + u) : d !== "suppressContentEditableWarning" && d !== "suppressHydrationWarning" && (Lr.hasOwnProperty(d) ? (u != null && d === "onScroll" && J("scroll", e), i || a === u || (i = [])) : (i = i || []).push(d, u));
    }
    n && (i = i || []).push("style", n);
    var d = i;
    (t.updateQueue = d) && (t.flags |= 4);
  }
};
Wd = function(e, t, n, r) {
  n !== r && (t.flags |= 4);
};
function pr(e, t) {
  if (!te) switch (e.tailMode) {
    case "hidden":
      t = e.tail;
      for (var n = null; t !== null; ) t.alternate !== null && (n = t), t = t.sibling;
      n === null ? e.tail = null : n.sibling = null;
      break;
    case "collapsed":
      n = e.tail;
      for (var r = null; n !== null; ) n.alternate !== null && (r = n), n = n.sibling;
      r === null ? t || e.tail === null ? e.tail = null : e.tail.sibling = null : r.sibling = null;
  }
}
function Se(e) {
  var t = e.alternate !== null && e.alternate.child === e.child, n = 0, r = 0;
  if (t) for (var l = e.child; l !== null; ) n |= l.lanes | l.childLanes, r |= l.subtreeFlags & 14680064, r |= l.flags & 14680064, l.return = e, l = l.sibling;
  else for (l = e.child; l !== null; ) n |= l.lanes | l.childLanes, r |= l.subtreeFlags, r |= l.flags, l.return = e, l = l.sibling;
  return e.subtreeFlags |= r, e.childLanes = n, t;
}
function $m(e, t, n) {
  var r = t.pendingProps;
  switch (As(t), t.tag) {
    case 2:
    case 16:
    case 15:
    case 0:
    case 11:
    case 7:
    case 8:
    case 12:
    case 9:
    case 14:
      return Se(t), null;
    case 1:
      return De(t.type) && li(), Se(t), null;
    case 3:
      return r = t.stateNode, Hn(), q(Oe), q(Ee), Bs(), r.pendingContext && (r.context = r.pendingContext, r.pendingContext = null), (e === null || e.child === null) && (Tl(t) ? t.flags |= 4 : e === null || e.memoizedState.isDehydrated && !(t.flags & 256) || (t.flags |= 1024, tt !== null && (as(tt), tt = null))), es(e, t), Se(t), null;
    case 5:
      Rs(t);
      var l = on(Vr.current);
      if (n = t.type, e !== null && t.stateNode != null) Ld(e, t, n, r, l), e.ref !== t.ref && (t.flags |= 512, t.flags |= 2097152);
      else {
        if (!r) {
          if (t.stateNode === null) throw Error(S(166));
          return Se(t), null;
        }
        if (e = on(ct.current), Tl(t)) {
          r = t.stateNode, n = t.type;
          var i = t.memoizedProps;
          switch (r[at] = t, r[Ur] = i, e = (t.mode & 1) !== 0, n) {
            case "dialog":
              J("cancel", r), J("close", r);
              break;
            case "iframe":
            case "object":
            case "embed":
              J("load", r);
              break;
            case "video":
            case "audio":
              for (l = 0; l < kr.length; l++) J(kr[l], r);
              break;
            case "source":
              J("error", r);
              break;
            case "img":
            case "image":
            case "link":
              J(
                "error",
                r
              ), J("load", r);
              break;
            case "details":
              J("toggle", r);
              break;
            case "input":
              Ca(r, i), J("invalid", r);
              break;
            case "select":
              r._wrapperState = { wasMultiple: !!i.multiple }, J("invalid", r);
              break;
            case "textarea":
              Aa(r, i), J("invalid", r);
          }
          No(n, i), l = null;
          for (var o in i) if (i.hasOwnProperty(o)) {
            var a = i[o];
            o === "children" ? typeof a == "string" ? r.textContent !== a && (i.suppressHydrationWarning !== !0 && El(r.textContent, a, e), l = ["children", a]) : typeof a == "number" && r.textContent !== "" + a && (i.suppressHydrationWarning !== !0 && El(
              r.textContent,
              a,
              e
            ), l = ["children", "" + a]) : Lr.hasOwnProperty(o) && a != null && o === "onScroll" && J("scroll", r);
          }
          switch (n) {
            case "input":
              vl(r), Pa(r, i, !0);
              break;
            case "textarea":
              vl(r), La(r);
              break;
            case "select":
            case "option":
              break;
            default:
              typeof i.onClick == "function" && (r.onclick = ri);
          }
          r = l, t.updateQueue = r, r !== null && (t.flags |= 4);
        } else {
          o = l.nodeType === 9 ? l : l.ownerDocument, e === "http://www.w3.org/1999/xhtml" && (e = sc(n)), e === "http://www.w3.org/1999/xhtml" ? n === "script" ? (e = o.createElement("div"), e.innerHTML = "<script><\/script>", e = e.removeChild(e.firstChild)) : typeof r.is == "string" ? e = o.createElement(n, { is: r.is }) : (e = o.createElement(n), n === "select" && (o = e, r.multiple ? o.multiple = !0 : r.size && (o.size = r.size))) : e = o.createElementNS(e, n), e[at] = t, e[Ur] = r, Ad(e, t, !1, !1), t.stateNode = e;
          e: {
            switch (o = zo(n, r), n) {
              case "dialog":
                J("cancel", e), J("close", e), l = r;
                break;
              case "iframe":
              case "object":
              case "embed":
                J("load", e), l = r;
                break;
              case "video":
              case "audio":
                for (l = 0; l < kr.length; l++) J(kr[l], e);
                l = r;
                break;
              case "source":
                J("error", e), l = r;
                break;
              case "img":
              case "image":
              case "link":
                J(
                  "error",
                  e
                ), J("load", e), l = r;
                break;
              case "details":
                J("toggle", e), l = r;
                break;
              case "input":
                Ca(e, r), l = _o(e, r), J("invalid", e);
                break;
              case "option":
                l = r;
                break;
              case "select":
                e._wrapperState = { wasMultiple: !!r.multiple }, l = se({}, r, { value: void 0 }), J("invalid", e);
                break;
              case "textarea":
                Aa(e, r), l = Eo(e, r), J("invalid", e);
                break;
              default:
                l = r;
            }
            No(n, l), a = l;
            for (i in a) if (a.hasOwnProperty(i)) {
              var u = a[i];
              i === "style" ? cc(e, u) : i === "dangerouslySetInnerHTML" ? (u = u ? u.__html : void 0, u != null && ac(e, u)) : i === "children" ? typeof u == "string" ? (n !== "textarea" || u !== "") && Wr(e, u) : typeof u == "number" && Wr(e, "" + u) : i !== "suppressContentEditableWarning" && i !== "suppressHydrationWarning" && i !== "autoFocus" && (Lr.hasOwnProperty(i) ? u != null && i === "onScroll" && J("scroll", e) : u != null && gs(e, i, u, o));
            }
            switch (n) {
              case "input":
                vl(e), Pa(e, r, !1);
                break;
              case "textarea":
                vl(e), La(e);
                break;
              case "option":
                r.value != null && e.setAttribute("value", "" + Qt(r.value));
                break;
              case "select":
                e.multiple = !!r.multiple, i = r.value, i != null ? Dn(e, !!r.multiple, i, !1) : r.defaultValue != null && Dn(
                  e,
                  !!r.multiple,
                  r.defaultValue,
                  !0
                );
                break;
              default:
                typeof l.onClick == "function" && (e.onclick = ri);
            }
            switch (n) {
              case "button":
              case "input":
              case "select":
              case "textarea":
                r = !!r.autoFocus;
                break e;
              case "img":
                r = !0;
                break e;
              default:
                r = !1;
            }
          }
          r && (t.flags |= 4);
        }
        t.ref !== null && (t.flags |= 512, t.flags |= 2097152);
      }
      return Se(t), null;
    case 6:
      if (e && t.stateNode != null) Wd(e, t, e.memoizedProps, r);
      else {
        if (typeof r != "string" && t.stateNode === null) throw Error(S(166));
        if (n = on(Vr.current), on(ct.current), Tl(t)) {
          if (r = t.stateNode, n = t.memoizedProps, r[at] = t, (i = r.nodeValue !== n) && (e = Re, e !== null)) switch (e.tag) {
            case 3:
              El(r.nodeValue, n, (e.mode & 1) !== 0);
              break;
            case 5:
              e.memoizedProps.suppressHydrationWarning !== !0 && El(r.nodeValue, n, (e.mode & 1) !== 0);
          }
          i && (t.flags |= 4);
        } else r = (n.nodeType === 9 ? n : n.ownerDocument).createTextNode(r), r[at] = t, t.stateNode = r;
      }
      return Se(t), null;
    case 13:
      if (q(ie), r = t.memoizedState, e === null || e.memoizedState !== null && e.memoizedState.dehydrated !== null) {
        if (te && Me !== null && t.mode & 1 && !(t.flags & 128)) Zc(), Kn(), t.flags |= 98560, i = !1;
        else if (i = Tl(t), r !== null && r.dehydrated !== null) {
          if (e === null) {
            if (!i) throw Error(S(318));
            if (i = t.memoizedState, i = i !== null ? i.dehydrated : null, !i) throw Error(S(317));
            i[at] = t;
          } else Kn(), !(t.flags & 128) && (t.memoizedState = null), t.flags |= 4;
          Se(t), i = !1;
        } else tt !== null && (as(tt), tt = null), i = !0;
        if (!i) return t.flags & 65536 ? t : null;
      }
      return t.flags & 128 ? (t.lanes = n, t) : (r = r !== null, r !== (e !== null && e.memoizedState !== null) && r && (t.child.flags |= 8192, t.mode & 1 && (e === null || ie.current & 1 ? pe === 0 && (pe = 3) : Js())), t.updateQueue !== null && (t.flags |= 4), Se(t), null);
    case 4:
      return Hn(), es(e, t), e === null && Br(t.stateNode.containerInfo), Se(t), null;
    case 10:
      return Ds(t.type._context), Se(t), null;
    case 17:
      return De(t.type) && li(), Se(t), null;
    case 19:
      if (q(ie), i = t.memoizedState, i === null) return Se(t), null;
      if (r = (t.flags & 128) !== 0, o = i.rendering, o === null) if (r) pr(i, !1);
      else {
        if (pe !== 0 || e !== null && e.flags & 128) for (e = t.child; e !== null; ) {
          if (o = di(e), o !== null) {
            for (t.flags |= 128, pr(i, !1), r = o.updateQueue, r !== null && (t.updateQueue = r, t.flags |= 4), t.subtreeFlags = 0, r = n, n = t.child; n !== null; ) i = n, e = r, i.flags &= 14680066, o = i.alternate, o === null ? (i.childLanes = 0, i.lanes = e, i.child = null, i.subtreeFlags = 0, i.memoizedProps = null, i.memoizedState = null, i.updateQueue = null, i.dependencies = null, i.stateNode = null) : (i.childLanes = o.childLanes, i.lanes = o.lanes, i.child = o.child, i.subtreeFlags = 0, i.deletions = null, i.memoizedProps = o.memoizedProps, i.memoizedState = o.memoizedState, i.updateQueue = o.updateQueue, i.type = o.type, e = o.dependencies, i.dependencies = e === null ? null : { lanes: e.lanes, firstContext: e.firstContext }), n = n.sibling;
            return Z(ie, ie.current & 1 | 2), t.child;
          }
          e = e.sibling;
        }
        i.tail !== null && ce() > bn && (t.flags |= 128, r = !0, pr(i, !1), t.lanes = 4194304);
      }
      else {
        if (!r) if (e = di(o), e !== null) {
          if (t.flags |= 128, r = !0, n = e.updateQueue, n !== null && (t.updateQueue = n, t.flags |= 4), pr(i, !0), i.tail === null && i.tailMode === "hidden" && !o.alternate && !te) return Se(t), null;
        } else 2 * ce() - i.renderingStartTime > bn && n !== 1073741824 && (t.flags |= 128, r = !0, pr(i, !1), t.lanes = 4194304);
        i.isBackwards ? (o.sibling = t.child, t.child = o) : (n = i.last, n !== null ? n.sibling = o : t.child = o, i.last = o);
      }
      return i.tail !== null ? (t = i.tail, i.rendering = t, i.tail = t.sibling, i.renderingStartTime = ce(), t.sibling = null, n = ie.current, Z(ie, r ? n & 1 | 2 : n & 1), t) : (Se(t), null);
    case 22:
    case 23:
      return Zs(), r = t.memoizedState !== null, e !== null && e.memoizedState !== null !== r && (t.flags |= 8192), r && t.mode & 1 ? Ie & 1073741824 && (Se(t), t.subtreeFlags & 6 && (t.flags |= 8192)) : Se(t), null;
    case 24:
      return null;
    case 25:
      return null;
  }
  throw Error(S(156, t.tag));
}
function Um(e, t) {
  switch (As(t), t.tag) {
    case 1:
      return De(t.type) && li(), e = t.flags, e & 65536 ? (t.flags = e & -65537 | 128, t) : null;
    case 3:
      return Hn(), q(Oe), q(Ee), Bs(), e = t.flags, e & 65536 && !(e & 128) ? (t.flags = e & -65537 | 128, t) : null;
    case 5:
      return Rs(t), null;
    case 13:
      if (q(ie), e = t.memoizedState, e !== null && e.dehydrated !== null) {
        if (t.alternate === null) throw Error(S(340));
        Kn();
      }
      return e = t.flags, e & 65536 ? (t.flags = e & -65537 | 128, t) : null;
    case 19:
      return q(ie), null;
    case 4:
      return Hn(), null;
    case 10:
      return Ds(t.type._context), null;
    case 22:
    case 23:
      return Zs(), null;
    case 24:
      return null;
    default:
      return null;
  }
}
var Cl = !1, je = !1, Km = typeof WeakSet == "function" ? WeakSet : Set, P = null;
function Wn(e, t) {
  var n = e.ref;
  if (n !== null) if (typeof n == "function") try {
    n(null);
  } catch (r) {
    ue(e, t, r);
  }
  else n.current = null;
}
function ts(e, t, n) {
  try {
    n();
  } catch (r) {
    ue(e, t, r);
  }
}
var wu = !1;
function Vm(e, t) {
  if (Mo = ei, e = Mc(), Cs(e)) {
    if ("selectionStart" in e) var n = { start: e.selectionStart, end: e.selectionEnd };
    else e: {
      n = (n = e.ownerDocument) && n.defaultView || window;
      var r = n.getSelection && n.getSelection();
      if (r && r.rangeCount !== 0) {
        n = r.anchorNode;
        var l = r.anchorOffset, i = r.focusNode;
        r = r.focusOffset;
        try {
          n.nodeType, i.nodeType;
        } catch {
          n = null;
          break e;
        }
        var o = 0, a = -1, u = -1, d = 0, v = 0, h = e, g = null;
        t: for (; ; ) {
          for (var x; h !== n || l !== 0 && h.nodeType !== 3 || (a = o + l), h !== i || r !== 0 && h.nodeType !== 3 || (u = o + r), h.nodeType === 3 && (o += h.nodeValue.length), (x = h.firstChild) !== null; )
            g = h, h = x;
          for (; ; ) {
            if (h === e) break t;
            if (g === n && ++d === l && (a = o), g === i && ++v === r && (u = o), (x = h.nextSibling) !== null) break;
            h = g, g = h.parentNode;
          }
          h = x;
        }
        n = a === -1 || u === -1 ? null : { start: a, end: u };
      } else n = null;
    }
    n = n || { start: 0, end: 0 };
  } else n = null;
  for (Ro = { focusedElem: e, selectionRange: n }, ei = !1, P = t; P !== null; ) if (t = P, e = t.child, (t.subtreeFlags & 1028) !== 0 && e !== null) e.return = t, P = e;
  else for (; P !== null; ) {
    t = P;
    try {
      var j = t.alternate;
      if (t.flags & 1024) switch (t.tag) {
        case 0:
        case 11:
        case 15:
          break;
        case 1:
          if (j !== null) {
            var N = j.memoizedProps, H = j.memoizedState, p = t.stateNode, c = p.getSnapshotBeforeUpdate(t.elementType === t.type ? N : qe(t.type, N), H);
            p.__reactInternalSnapshotBeforeUpdate = c;
          }
          break;
        case 3:
          var m = t.stateNode.containerInfo;
          m.nodeType === 1 ? m.textContent = "" : m.nodeType === 9 && m.documentElement && m.removeChild(m.documentElement);
          break;
        case 5:
        case 6:
        case 4:
        case 17:
          break;
        default:
          throw Error(S(163));
      }
    } catch (_) {
      ue(t, t.return, _);
    }
    if (e = t.sibling, e !== null) {
      e.return = t.return, P = e;
      break;
    }
    P = t.return;
  }
  return j = wu, wu = !1, j;
}
function zr(e, t, n) {
  var r = t.updateQueue;
  if (r = r !== null ? r.lastEffect : null, r !== null) {
    var l = r = r.next;
    do {
      if ((l.tag & e) === e) {
        var i = l.destroy;
        l.destroy = void 0, i !== void 0 && ts(t, n, i);
      }
      l = l.next;
    } while (l !== r);
  }
}
function zi(e, t) {
  if (t = t.updateQueue, t = t !== null ? t.lastEffect : null, t !== null) {
    var n = t = t.next;
    do {
      if ((n.tag & e) === e) {
        var r = n.create;
        n.destroy = r();
      }
      n = n.next;
    } while (n !== t);
  }
}
function ns(e) {
  var t = e.ref;
  if (t !== null) {
    var n = e.stateNode;
    switch (e.tag) {
      case 5:
        e = n;
        break;
      default:
        e = n;
    }
    typeof t == "function" ? t(e) : t.current = e;
  }
}
function Od(e) {
  var t = e.alternate;
  t !== null && (e.alternate = null, Od(t)), e.child = null, e.deletions = null, e.sibling = null, e.tag === 5 && (t = e.stateNode, t !== null && (delete t[at], delete t[Ur], delete t[Uo], delete t[Tm], delete t[Nm])), e.stateNode = null, e.return = null, e.dependencies = null, e.memoizedProps = null, e.memoizedState = null, e.pendingProps = null, e.stateNode = null, e.updateQueue = null;
}
function Dd(e) {
  return e.tag === 5 || e.tag === 3 || e.tag === 4;
}
function _u(e) {
  e: for (; ; ) {
    for (; e.sibling === null; ) {
      if (e.return === null || Dd(e.return)) return null;
      e = e.return;
    }
    for (e.sibling.return = e.return, e = e.sibling; e.tag !== 5 && e.tag !== 6 && e.tag !== 18; ) {
      if (e.flags & 2 || e.child === null || e.tag === 4) continue e;
      e.child.return = e, e = e.child;
    }
    if (!(e.flags & 2)) return e.stateNode;
  }
}
function rs(e, t, n) {
  var r = e.tag;
  if (r === 5 || r === 6) e = e.stateNode, t ? n.nodeType === 8 ? n.parentNode.insertBefore(e, t) : n.insertBefore(e, t) : (n.nodeType === 8 ? (t = n.parentNode, t.insertBefore(e, n)) : (t = n, t.appendChild(e)), n = n._reactRootContainer, n != null || t.onclick !== null || (t.onclick = ri));
  else if (r !== 4 && (e = e.child, e !== null)) for (rs(e, t, n), e = e.sibling; e !== null; ) rs(e, t, n), e = e.sibling;
}
function ls(e, t, n) {
  var r = e.tag;
  if (r === 5 || r === 6) e = e.stateNode, t ? n.insertBefore(e, t) : n.appendChild(e);
  else if (r !== 4 && (e = e.child, e !== null)) for (ls(e, t, n), e = e.sibling; e !== null; ) ls(e, t, n), e = e.sibling;
}
var ye = null, et = !1;
function Pt(e, t, n) {
  for (n = n.child; n !== null; ) Fd(e, t, n), n = n.sibling;
}
function Fd(e, t, n) {
  if (ut && typeof ut.onCommitFiberUnmount == "function") try {
    ut.onCommitFiberUnmount(ki, n);
  } catch {
  }
  switch (n.tag) {
    case 5:
      je || Wn(n, t);
    case 6:
      var r = ye, l = et;
      ye = null, Pt(e, t, n), ye = r, et = l, ye !== null && (et ? (e = ye, n = n.stateNode, e.nodeType === 8 ? e.parentNode.removeChild(n) : e.removeChild(n)) : ye.removeChild(n.stateNode));
      break;
    case 18:
      ye !== null && (et ? (e = ye, n = n.stateNode, e.nodeType === 8 ? no(e.parentNode, n) : e.nodeType === 1 && no(e, n), Ir(e)) : no(ye, n.stateNode));
      break;
    case 4:
      r = ye, l = et, ye = n.stateNode.containerInfo, et = !0, Pt(e, t, n), ye = r, et = l;
      break;
    case 0:
    case 11:
    case 14:
    case 15:
      if (!je && (r = n.updateQueue, r !== null && (r = r.lastEffect, r !== null))) {
        l = r = r.next;
        do {
          var i = l, o = i.destroy;
          i = i.tag, o !== void 0 && (i & 2 || i & 4) && ts(n, t, o), l = l.next;
        } while (l !== r);
      }
      Pt(e, t, n);
      break;
    case 1:
      if (!je && (Wn(n, t), r = n.stateNode, typeof r.componentWillUnmount == "function")) try {
        r.props = n.memoizedProps, r.state = n.memoizedState, r.componentWillUnmount();
      } catch (a) {
        ue(n, t, a);
      }
      Pt(e, t, n);
      break;
    case 21:
      Pt(e, t, n);
      break;
    case 22:
      n.mode & 1 ? (je = (r = je) || n.memoizedState !== null, Pt(e, t, n), je = r) : Pt(e, t, n);
      break;
    default:
      Pt(e, t, n);
  }
}
function Su(e) {
  var t = e.updateQueue;
  if (t !== null) {
    e.updateQueue = null;
    var n = e.stateNode;
    n === null && (n = e.stateNode = new Km()), t.forEach(function(r) {
      var l = qm.bind(null, e, r);
      n.has(r) || (n.add(r), r.then(l, l));
    });
  }
}
function Je(e, t) {
  var n = t.deletions;
  if (n !== null) for (var r = 0; r < n.length; r++) {
    var l = n[r];
    try {
      var i = e, o = t, a = o;
      e: for (; a !== null; ) {
        switch (a.tag) {
          case 5:
            ye = a.stateNode, et = !1;
            break e;
          case 3:
            ye = a.stateNode.containerInfo, et = !0;
            break e;
          case 4:
            ye = a.stateNode.containerInfo, et = !0;
            break e;
        }
        a = a.return;
      }
      if (ye === null) throw Error(S(160));
      Fd(i, o, l), ye = null, et = !1;
      var u = l.alternate;
      u !== null && (u.return = null), l.return = null;
    } catch (d) {
      ue(l, t, d);
    }
  }
  if (t.subtreeFlags & 12854) for (t = t.child; t !== null; ) Id(t, e), t = t.sibling;
}
function Id(e, t) {
  var n = e.alternate, r = e.flags;
  switch (e.tag) {
    case 0:
    case 11:
    case 14:
    case 15:
      if (Je(t, e), ot(e), r & 4) {
        try {
          zr(3, e, e.return), zi(3, e);
        } catch (N) {
          ue(e, e.return, N);
        }
        try {
          zr(5, e, e.return);
        } catch (N) {
          ue(e, e.return, N);
        }
      }
      break;
    case 1:
      Je(t, e), ot(e), r & 512 && n !== null && Wn(n, n.return);
      break;
    case 5:
      if (Je(t, e), ot(e), r & 512 && n !== null && Wn(n, n.return), e.flags & 32) {
        var l = e.stateNode;
        try {
          Wr(l, "");
        } catch (N) {
          ue(e, e.return, N);
        }
      }
      if (r & 4 && (l = e.stateNode, l != null)) {
        var i = e.memoizedProps, o = n !== null ? n.memoizedProps : i, a = e.type, u = e.updateQueue;
        if (e.updateQueue = null, u !== null) try {
          a === "input" && i.type === "radio" && i.name != null && ic(l, i), zo(a, o);
          var d = zo(a, i);
          for (o = 0; o < u.length; o += 2) {
            var v = u[o], h = u[o + 1];
            v === "style" ? cc(l, h) : v === "dangerouslySetInnerHTML" ? ac(l, h) : v === "children" ? Wr(l, h) : gs(l, v, h, d);
          }
          switch (a) {
            case "input":
              So(l, i);
              break;
            case "textarea":
              oc(l, i);
              break;
            case "select":
              var g = l._wrapperState.wasMultiple;
              l._wrapperState.wasMultiple = !!i.multiple;
              var x = i.value;
              x != null ? Dn(l, !!i.multiple, x, !1) : g !== !!i.multiple && (i.defaultValue != null ? Dn(
                l,
                !!i.multiple,
                i.defaultValue,
                !0
              ) : Dn(l, !!i.multiple, i.multiple ? [] : "", !1));
          }
          l[Ur] = i;
        } catch (N) {
          ue(e, e.return, N);
        }
      }
      break;
    case 6:
      if (Je(t, e), ot(e), r & 4) {
        if (e.stateNode === null) throw Error(S(162));
        l = e.stateNode, i = e.memoizedProps;
        try {
          l.nodeValue = i;
        } catch (N) {
          ue(e, e.return, N);
        }
      }
      break;
    case 3:
      if (Je(t, e), ot(e), r & 4 && n !== null && n.memoizedState.isDehydrated) try {
        Ir(t.containerInfo);
      } catch (N) {
        ue(e, e.return, N);
      }
      break;
    case 4:
      Je(t, e), ot(e);
      break;
    case 13:
      Je(t, e), ot(e), l = e.child, l.flags & 8192 && (i = l.memoizedState !== null, l.stateNode.isHidden = i, !i || l.alternate !== null && l.alternate.memoizedState !== null || (Xs = ce())), r & 4 && Su(e);
      break;
    case 22:
      if (v = n !== null && n.memoizedState !== null, e.mode & 1 ? (je = (d = je) || v, Je(t, e), je = d) : Je(t, e), ot(e), r & 8192) {
        if (d = e.memoizedState !== null, (e.stateNode.isHidden = d) && !v && e.mode & 1) for (P = e, v = e.child; v !== null; ) {
          for (h = P = v; P !== null; ) {
            switch (g = P, x = g.child, g.tag) {
              case 0:
              case 11:
              case 14:
              case 15:
                zr(4, g, g.return);
                break;
              case 1:
                Wn(g, g.return);
                var j = g.stateNode;
                if (typeof j.componentWillUnmount == "function") {
                  r = g, n = g.return;
                  try {
                    t = r, j.props = t.memoizedProps, j.state = t.memoizedState, j.componentWillUnmount();
                  } catch (N) {
                    ue(r, n, N);
                  }
                }
                break;
              case 5:
                Wn(g, g.return);
                break;
              case 22:
                if (g.memoizedState !== null) {
                  Eu(h);
                  continue;
                }
            }
            x !== null ? (x.return = g, P = x) : Eu(h);
          }
          v = v.sibling;
        }
        e: for (v = null, h = e; ; ) {
          if (h.tag === 5) {
            if (v === null) {
              v = h;
              try {
                l = h.stateNode, d ? (i = l.style, typeof i.setProperty == "function" ? i.setProperty("display", "none", "important") : i.display = "none") : (a = h.stateNode, u = h.memoizedProps.style, o = u != null && u.hasOwnProperty("display") ? u.display : null, a.style.display = uc("display", o));
              } catch (N) {
                ue(e, e.return, N);
              }
            }
          } else if (h.tag === 6) {
            if (v === null) try {
              h.stateNode.nodeValue = d ? "" : h.memoizedProps;
            } catch (N) {
              ue(e, e.return, N);
            }
          } else if ((h.tag !== 22 && h.tag !== 23 || h.memoizedState === null || h === e) && h.child !== null) {
            h.child.return = h, h = h.child;
            continue;
          }
          if (h === e) break e;
          for (; h.sibling === null; ) {
            if (h.return === null || h.return === e) break e;
            v === h && (v = null), h = h.return;
          }
          v === h && (v = null), h.sibling.return = h.return, h = h.sibling;
        }
      }
      break;
    case 19:
      Je(t, e), ot(e), r & 4 && Su(e);
      break;
    case 21:
      break;
    default:
      Je(
        t,
        e
      ), ot(e);
  }
}
function ot(e) {
  var t = e.flags;
  if (t & 2) {
    try {
      e: {
        for (var n = e.return; n !== null; ) {
          if (Dd(n)) {
            var r = n;
            break e;
          }
          n = n.return;
        }
        throw Error(S(160));
      }
      switch (r.tag) {
        case 5:
          var l = r.stateNode;
          r.flags & 32 && (Wr(l, ""), r.flags &= -33);
          var i = _u(e);
          ls(e, i, l);
          break;
        case 3:
        case 4:
          var o = r.stateNode.containerInfo, a = _u(e);
          rs(e, a, o);
          break;
        default:
          throw Error(S(161));
      }
    } catch (u) {
      ue(e, e.return, u);
    }
    e.flags &= -3;
  }
  t & 4096 && (e.flags &= -4097);
}
function Hm(e, t, n) {
  P = e, Md(e);
}
function Md(e, t, n) {
  for (var r = (e.mode & 1) !== 0; P !== null; ) {
    var l = P, i = l.child;
    if (l.tag === 22 && r) {
      var o = l.memoizedState !== null || Cl;
      if (!o) {
        var a = l.alternate, u = a !== null && a.memoizedState !== null || je;
        a = Cl;
        var d = je;
        if (Cl = o, (je = u) && !d) for (P = l; P !== null; ) o = P, u = o.child, o.tag === 22 && o.memoizedState !== null ? Tu(l) : u !== null ? (u.return = o, P = u) : Tu(l);
        for (; i !== null; ) P = i, Md(i), i = i.sibling;
        P = l, Cl = a, je = d;
      }
      ju(e);
    } else l.subtreeFlags & 8772 && i !== null ? (i.return = l, P = i) : ju(e);
  }
}
function ju(e) {
  for (; P !== null; ) {
    var t = P;
    if (t.flags & 8772) {
      var n = t.alternate;
      try {
        if (t.flags & 8772) switch (t.tag) {
          case 0:
          case 11:
          case 15:
            je || zi(5, t);
            break;
          case 1:
            var r = t.stateNode;
            if (t.flags & 4 && !je) if (n === null) r.componentDidMount();
            else {
              var l = t.elementType === t.type ? n.memoizedProps : qe(t.type, n.memoizedProps);
              r.componentDidUpdate(l, n.memoizedState, r.__reactInternalSnapshotBeforeUpdate);
            }
            var i = t.updateQueue;
            i !== null && au(t, i, r);
            break;
          case 3:
            var o = t.updateQueue;
            if (o !== null) {
              if (n = null, t.child !== null) switch (t.child.tag) {
                case 5:
                  n = t.child.stateNode;
                  break;
                case 1:
                  n = t.child.stateNode;
              }
              au(t, o, n);
            }
            break;
          case 5:
            var a = t.stateNode;
            if (n === null && t.flags & 4) {
              n = a;
              var u = t.memoizedProps;
              switch (t.type) {
                case "button":
                case "input":
                case "select":
                case "textarea":
                  u.autoFocus && n.focus();
                  break;
                case "img":
                  u.src && (n.src = u.src);
              }
            }
            break;
          case 6:
            break;
          case 4:
            break;
          case 12:
            break;
          case 13:
            if (t.memoizedState === null) {
              var d = t.alternate;
              if (d !== null) {
                var v = d.memoizedState;
                if (v !== null) {
                  var h = v.dehydrated;
                  h !== null && Ir(h);
                }
              }
            }
            break;
          case 19:
          case 17:
          case 21:
          case 22:
          case 23:
          case 25:
            break;
          default:
            throw Error(S(163));
        }
        je || t.flags & 512 && ns(t);
      } catch (g) {
        ue(t, t.return, g);
      }
    }
    if (t === e) {
      P = null;
      break;
    }
    if (n = t.sibling, n !== null) {
      n.return = t.return, P = n;
      break;
    }
    P = t.return;
  }
}
function Eu(e) {
  for (; P !== null; ) {
    var t = P;
    if (t === e) {
      P = null;
      break;
    }
    var n = t.sibling;
    if (n !== null) {
      n.return = t.return, P = n;
      break;
    }
    P = t.return;
  }
}
function Tu(e) {
  for (; P !== null; ) {
    var t = P;
    try {
      switch (t.tag) {
        case 0:
        case 11:
        case 15:
          var n = t.return;
          try {
            zi(4, t);
          } catch (u) {
            ue(t, n, u);
          }
          break;
        case 1:
          var r = t.stateNode;
          if (typeof r.componentDidMount == "function") {
            var l = t.return;
            try {
              r.componentDidMount();
            } catch (u) {
              ue(t, l, u);
            }
          }
          var i = t.return;
          try {
            ns(t);
          } catch (u) {
            ue(t, i, u);
          }
          break;
        case 5:
          var o = t.return;
          try {
            ns(t);
          } catch (u) {
            ue(t, o, u);
          }
      }
    } catch (u) {
      ue(t, t.return, u);
    }
    if (t === e) {
      P = null;
      break;
    }
    var a = t.sibling;
    if (a !== null) {
      a.return = t.return, P = a;
      break;
    }
    P = t.return;
  }
}
var Qm = Math.ceil, mi = St.ReactCurrentDispatcher, bs = St.ReactCurrentOwner, Ge = St.ReactCurrentBatchConfig, Q = 0, ge = null, de = null, xe = 0, Ie = 0, On = Xt(0), pe = 0, Gr = null, fn = 0, Ci = 0, Gs = 0, Cr = null, Le = null, Xs = 0, bn = 1 / 0, mt = null, hi = !1, is = null, Kt = null, Pl = !1, It = null, gi = 0, Pr = 0, os = null, Vl = -1, Hl = 0;
function Ne() {
  return Q & 6 ? ce() : Vl !== -1 ? Vl : Vl = ce();
}
function Vt(e) {
  return e.mode & 1 ? Q & 2 && xe !== 0 ? xe & -xe : Cm.transition !== null ? (Hl === 0 && (Hl = _c()), Hl) : (e = X, e !== 0 || (e = window.event, e = e === void 0 ? 16 : Cc(e.type)), e) : 1;
}
function rt(e, t, n, r) {
  if (50 < Pr) throw Pr = 0, os = null, Error(S(185));
  Zr(e, n, r), (!(Q & 2) || e !== ge) && (e === ge && (!(Q & 2) && (Ci |= n), pe === 4 && Dt(e, xe)), Fe(e, r), n === 1 && Q === 0 && !(t.mode & 1) && (bn = ce() + 500, Ei && Yt()));
}
function Fe(e, t) {
  var n = e.callbackNode;
  Cp(e, t);
  var r = ql(e, e === ge ? xe : 0);
  if (r === 0) n !== null && Da(n), e.callbackNode = null, e.callbackPriority = 0;
  else if (t = r & -r, e.callbackPriority !== t) {
    if (n != null && Da(n), t === 1) e.tag === 0 ? zm(Nu.bind(null, e)) : Gc(Nu.bind(null, e)), jm(function() {
      !(Q & 6) && Yt();
    }), n = null;
    else {
      switch (Sc(r)) {
        case 1:
          n = ws;
          break;
        case 4:
          n = kc;
          break;
        case 16:
          n = Jl;
          break;
        case 536870912:
          n = wc;
          break;
        default:
          n = Jl;
      }
      n = Qd(n, Rd.bind(null, e));
    }
    e.callbackPriority = t, e.callbackNode = n;
  }
}
function Rd(e, t) {
  if (Vl = -1, Hl = 0, Q & 6) throw Error(S(327));
  var n = e.callbackNode;
  if (Bn() && e.callbackNode !== n) return null;
  var r = ql(e, e === ge ? xe : 0);
  if (r === 0) return null;
  if (r & 30 || r & e.expiredLanes || t) t = vi(e, r);
  else {
    t = r;
    var l = Q;
    Q |= 2;
    var i = $d();
    (ge !== e || xe !== t) && (mt = null, bn = ce() + 500, sn(e, t));
    do
      try {
        Xm();
        break;
      } catch (a) {
        Bd(e, a);
      }
    while (!0);
    Os(), mi.current = i, Q = l, de !== null ? t = 0 : (ge = null, xe = 0, t = pe);
  }
  if (t !== 0) {
    if (t === 2 && (l = Wo(e), l !== 0 && (r = l, t = ss(e, l))), t === 1) throw n = Gr, sn(e, 0), Dt(e, r), Fe(e, ce()), n;
    if (t === 6) Dt(e, r);
    else {
      if (l = e.current.alternate, !(r & 30) && !bm(l) && (t = vi(e, r), t === 2 && (i = Wo(e), i !== 0 && (r = i, t = ss(e, i))), t === 1)) throw n = Gr, sn(e, 0), Dt(e, r), Fe(e, ce()), n;
      switch (e.finishedWork = l, e.finishedLanes = r, t) {
        case 0:
        case 1:
          throw Error(S(345));
        case 2:
          tn(e, Le, mt);
          break;
        case 3:
          if (Dt(e, r), (r & 130023424) === r && (t = Xs + 500 - ce(), 10 < t)) {
            if (ql(e, 0) !== 0) break;
            if (l = e.suspendedLanes, (l & r) !== r) {
              Ne(), e.pingedLanes |= e.suspendedLanes & l;
              break;
            }
            e.timeoutHandle = $o(tn.bind(null, e, Le, mt), t);
            break;
          }
          tn(e, Le, mt);
          break;
        case 4:
          if (Dt(e, r), (r & 4194240) === r) break;
          for (t = e.eventTimes, l = -1; 0 < r; ) {
            var o = 31 - nt(r);
            i = 1 << o, o = t[o], o > l && (l = o), r &= ~i;
          }
          if (r = l, r = ce() - r, r = (120 > r ? 120 : 480 > r ? 480 : 1080 > r ? 1080 : 1920 > r ? 1920 : 3e3 > r ? 3e3 : 4320 > r ? 4320 : 1960 * Qm(r / 1960)) - r, 10 < r) {
            e.timeoutHandle = $o(tn.bind(null, e, Le, mt), r);
            break;
          }
          tn(e, Le, mt);
          break;
        case 5:
          tn(e, Le, mt);
          break;
        default:
          throw Error(S(329));
      }
    }
  }
  return Fe(e, ce()), e.callbackNode === n ? Rd.bind(null, e) : null;
}
function ss(e, t) {
  var n = Cr;
  return e.current.memoizedState.isDehydrated && (sn(e, t).flags |= 256), e = vi(e, t), e !== 2 && (t = Le, Le = n, t !== null && as(t)), e;
}
function as(e) {
  Le === null ? Le = e : Le.push.apply(Le, e);
}
function bm(e) {
  for (var t = e; ; ) {
    if (t.flags & 16384) {
      var n = t.updateQueue;
      if (n !== null && (n = n.stores, n !== null)) for (var r = 0; r < n.length; r++) {
        var l = n[r], i = l.getSnapshot;
        l = l.value;
        try {
          if (!lt(i(), l)) return !1;
        } catch {
          return !1;
        }
      }
    }
    if (n = t.child, t.subtreeFlags & 16384 && n !== null) n.return = t, t = n;
    else {
      if (t === e) break;
      for (; t.sibling === null; ) {
        if (t.return === null || t.return === e) return !0;
        t = t.return;
      }
      t.sibling.return = t.return, t = t.sibling;
    }
  }
  return !0;
}
function Dt(e, t) {
  for (t &= ~Gs, t &= ~Ci, e.suspendedLanes |= t, e.pingedLanes &= ~t, e = e.expirationTimes; 0 < t; ) {
    var n = 31 - nt(t), r = 1 << n;
    e[n] = -1, t &= ~r;
  }
}
function Nu(e) {
  if (Q & 6) throw Error(S(327));
  Bn();
  var t = ql(e, 0);
  if (!(t & 1)) return Fe(e, ce()), null;
  var n = vi(e, t);
  if (e.tag !== 0 && n === 2) {
    var r = Wo(e);
    r !== 0 && (t = r, n = ss(e, r));
  }
  if (n === 1) throw n = Gr, sn(e, 0), Dt(e, t), Fe(e, ce()), n;
  if (n === 6) throw Error(S(345));
  return e.finishedWork = e.current.alternate, e.finishedLanes = t, tn(e, Le, mt), Fe(e, ce()), null;
}
function Ys(e, t) {
  var n = Q;
  Q |= 1;
  try {
    return e(t);
  } finally {
    Q = n, Q === 0 && (bn = ce() + 500, Ei && Yt());
  }
}
function pn(e) {
  It !== null && It.tag === 0 && !(Q & 6) && Bn();
  var t = Q;
  Q |= 1;
  var n = Ge.transition, r = X;
  try {
    if (Ge.transition = null, X = 1, e) return e();
  } finally {
    X = r, Ge.transition = n, Q = t, !(Q & 6) && Yt();
  }
}
function Zs() {
  Ie = On.current, q(On);
}
function sn(e, t) {
  e.finishedWork = null, e.finishedLanes = 0;
  var n = e.timeoutHandle;
  if (n !== -1 && (e.timeoutHandle = -1, Sm(n)), de !== null) for (n = de.return; n !== null; ) {
    var r = n;
    switch (As(r), r.tag) {
      case 1:
        r = r.type.childContextTypes, r != null && li();
        break;
      case 3:
        Hn(), q(Oe), q(Ee), Bs();
        break;
      case 5:
        Rs(r);
        break;
      case 4:
        Hn();
        break;
      case 13:
        q(ie);
        break;
      case 19:
        q(ie);
        break;
      case 10:
        Ds(r.type._context);
        break;
      case 22:
      case 23:
        Zs();
    }
    n = n.return;
  }
  if (ge = e, de = e = Ht(e.current, null), xe = Ie = t, pe = 0, Gr = null, Gs = Ci = fn = 0, Le = Cr = null, ln !== null) {
    for (t = 0; t < ln.length; t++) if (n = ln[t], r = n.interleaved, r !== null) {
      n.interleaved = null;
      var l = r.next, i = n.pending;
      if (i !== null) {
        var o = i.next;
        i.next = l, r.next = o;
      }
      n.pending = r;
    }
    ln = null;
  }
  return e;
}
function Bd(e, t) {
  do {
    var n = de;
    try {
      if (Os(), $l.current = pi, fi) {
        for (var r = oe.memoizedState; r !== null; ) {
          var l = r.queue;
          l !== null && (l.pending = null), r = r.next;
        }
        fi = !1;
      }
      if (dn = 0, me = fe = oe = null, Nr = !1, Hr = 0, bs.current = null, n === null || n.return === null) {
        pe = 1, Gr = t, de = null;
        break;
      }
      e: {
        var i = e, o = n.return, a = n, u = t;
        if (t = xe, a.flags |= 32768, u !== null && typeof u == "object" && typeof u.then == "function") {
          var d = u, v = a, h = v.tag;
          if (!(v.mode & 1) && (h === 0 || h === 11 || h === 15)) {
            var g = v.alternate;
            g ? (v.updateQueue = g.updateQueue, v.memoizedState = g.memoizedState, v.lanes = g.lanes) : (v.updateQueue = null, v.memoizedState = null);
          }
          var x = mu(o);
          if (x !== null) {
            x.flags &= -257, hu(x, o, a, i, t), x.mode & 1 && pu(i, d, t), t = x, u = d;
            var j = t.updateQueue;
            if (j === null) {
              var N = /* @__PURE__ */ new Set();
              N.add(u), t.updateQueue = N;
            } else j.add(u);
            break e;
          } else {
            if (!(t & 1)) {
              pu(i, d, t), Js();
              break e;
            }
            u = Error(S(426));
          }
        } else if (te && a.mode & 1) {
          var H = mu(o);
          if (H !== null) {
            !(H.flags & 65536) && (H.flags |= 256), hu(H, o, a, i, t), Ls(Qn(u, a));
            break e;
          }
        }
        i = u = Qn(u, a), pe !== 4 && (pe = 2), Cr === null ? Cr = [i] : Cr.push(i), i = o;
        do {
          switch (i.tag) {
            case 3:
              i.flags |= 65536, t &= -t, i.lanes |= t;
              var p = Sd(i, u, t);
              su(i, p);
              break e;
            case 1:
              a = u;
              var c = i.type, m = i.stateNode;
              if (!(i.flags & 128) && (typeof c.getDerivedStateFromError == "function" || m !== null && typeof m.componentDidCatch == "function" && (Kt === null || !Kt.has(m)))) {
                i.flags |= 65536, t &= -t, i.lanes |= t;
                var _ = jd(i, a, t);
                su(i, _);
                break e;
              }
          }
          i = i.return;
        } while (i !== null);
      }
      Kd(n);
    } catch (E) {
      t = E, de === n && n !== null && (de = n = n.return);
      continue;
    }
    break;
  } while (!0);
}
function $d() {
  var e = mi.current;
  return mi.current = pi, e === null ? pi : e;
}
function Js() {
  (pe === 0 || pe === 3 || pe === 2) && (pe = 4), ge === null || !(fn & 268435455) && !(Ci & 268435455) || Dt(ge, xe);
}
function vi(e, t) {
  var n = Q;
  Q |= 2;
  var r = $d();
  (ge !== e || xe !== t) && (mt = null, sn(e, t));
  do
    try {
      Gm();
      break;
    } catch (l) {
      Bd(e, l);
    }
  while (!0);
  if (Os(), Q = n, mi.current = r, de !== null) throw Error(S(261));
  return ge = null, xe = 0, pe;
}
function Gm() {
  for (; de !== null; ) Ud(de);
}
function Xm() {
  for (; de !== null && !kp(); ) Ud(de);
}
function Ud(e) {
  var t = Hd(e.alternate, e, Ie);
  e.memoizedProps = e.pendingProps, t === null ? Kd(e) : de = t, bs.current = null;
}
function Kd(e) {
  var t = e;
  do {
    var n = t.alternate;
    if (e = t.return, t.flags & 32768) {
      if (n = Um(n, t), n !== null) {
        n.flags &= 32767, de = n;
        return;
      }
      if (e !== null) e.flags |= 32768, e.subtreeFlags = 0, e.deletions = null;
      else {
        pe = 6, de = null;
        return;
      }
    } else if (n = $m(n, t, Ie), n !== null) {
      de = n;
      return;
    }
    if (t = t.sibling, t !== null) {
      de = t;
      return;
    }
    de = t = e;
  } while (t !== null);
  pe === 0 && (pe = 5);
}
function tn(e, t, n) {
  var r = X, l = Ge.transition;
  try {
    Ge.transition = null, X = 1, Ym(e, t, n, r);
  } finally {
    Ge.transition = l, X = r;
  }
  return null;
}
function Ym(e, t, n, r) {
  do
    Bn();
  while (It !== null);
  if (Q & 6) throw Error(S(327));
  n = e.finishedWork;
  var l = e.finishedLanes;
  if (n === null) return null;
  if (e.finishedWork = null, e.finishedLanes = 0, n === e.current) throw Error(S(177));
  e.callbackNode = null, e.callbackPriority = 0;
  var i = n.lanes | n.childLanes;
  if (Pp(e, i), e === ge && (de = ge = null, xe = 0), !(n.subtreeFlags & 2064) && !(n.flags & 2064) || Pl || (Pl = !0, Qd(Jl, function() {
    return Bn(), null;
  })), i = (n.flags & 15990) !== 0, n.subtreeFlags & 15990 || i) {
    i = Ge.transition, Ge.transition = null;
    var o = X;
    X = 1;
    var a = Q;
    Q |= 4, bs.current = null, Vm(e, n), Id(n, e), gm(Ro), ei = !!Mo, Ro = Mo = null, e.current = n, Hm(n), wp(), Q = a, X = o, Ge.transition = i;
  } else e.current = n;
  if (Pl && (Pl = !1, It = e, gi = l), i = e.pendingLanes, i === 0 && (Kt = null), jp(n.stateNode), Fe(e, ce()), t !== null) for (r = e.onRecoverableError, n = 0; n < t.length; n++) l = t[n], r(l.value, { componentStack: l.stack, digest: l.digest });
  if (hi) throw hi = !1, e = is, is = null, e;
  return gi & 1 && e.tag !== 0 && Bn(), i = e.pendingLanes, i & 1 ? e === os ? Pr++ : (Pr = 0, os = e) : Pr = 0, Yt(), null;
}
function Bn() {
  if (It !== null) {
    var e = Sc(gi), t = Ge.transition, n = X;
    try {
      if (Ge.transition = null, X = 16 > e ? 16 : e, It === null) var r = !1;
      else {
        if (e = It, It = null, gi = 0, Q & 6) throw Error(S(331));
        var l = Q;
        for (Q |= 4, P = e.current; P !== null; ) {
          var i = P, o = i.child;
          if (P.flags & 16) {
            var a = i.deletions;
            if (a !== null) {
              for (var u = 0; u < a.length; u++) {
                var d = a[u];
                for (P = d; P !== null; ) {
                  var v = P;
                  switch (v.tag) {
                    case 0:
                    case 11:
                    case 15:
                      zr(8, v, i);
                  }
                  var h = v.child;
                  if (h !== null) h.return = v, P = h;
                  else for (; P !== null; ) {
                    v = P;
                    var g = v.sibling, x = v.return;
                    if (Od(v), v === d) {
                      P = null;
                      break;
                    }
                    if (g !== null) {
                      g.return = x, P = g;
                      break;
                    }
                    P = x;
                  }
                }
              }
              var j = i.alternate;
              if (j !== null) {
                var N = j.child;
                if (N !== null) {
                  j.child = null;
                  do {
                    var H = N.sibling;
                    N.sibling = null, N = H;
                  } while (N !== null);
                }
              }
              P = i;
            }
          }
          if (i.subtreeFlags & 2064 && o !== null) o.return = i, P = o;
          else e: for (; P !== null; ) {
            if (i = P, i.flags & 2048) switch (i.tag) {
              case 0:
              case 11:
              case 15:
                zr(9, i, i.return);
            }
            var p = i.sibling;
            if (p !== null) {
              p.return = i.return, P = p;
              break e;
            }
            P = i.return;
          }
        }
        var c = e.current;
        for (P = c; P !== null; ) {
          o = P;
          var m = o.child;
          if (o.subtreeFlags & 2064 && m !== null) m.return = o, P = m;
          else e: for (o = c; P !== null; ) {
            if (a = P, a.flags & 2048) try {
              switch (a.tag) {
                case 0:
                case 11:
                case 15:
                  zi(9, a);
              }
            } catch (E) {
              ue(a, a.return, E);
            }
            if (a === o) {
              P = null;
              break e;
            }
            var _ = a.sibling;
            if (_ !== null) {
              _.return = a.return, P = _;
              break e;
            }
            P = a.return;
          }
        }
        if (Q = l, Yt(), ut && typeof ut.onPostCommitFiberRoot == "function") try {
          ut.onPostCommitFiberRoot(ki, e);
        } catch {
        }
        r = !0;
      }
      return r;
    } finally {
      X = n, Ge.transition = t;
    }
  }
  return !1;
}
function zu(e, t, n) {
  t = Qn(n, t), t = Sd(e, t, 1), e = Ut(e, t, 1), t = Ne(), e !== null && (Zr(e, 1, t), Fe(e, t));
}
function ue(e, t, n) {
  if (e.tag === 3) zu(e, e, n);
  else for (; t !== null; ) {
    if (t.tag === 3) {
      zu(t, e, n);
      break;
    } else if (t.tag === 1) {
      var r = t.stateNode;
      if (typeof t.type.getDerivedStateFromError == "function" || typeof r.componentDidCatch == "function" && (Kt === null || !Kt.has(r))) {
        e = Qn(n, e), e = jd(t, e, 1), t = Ut(t, e, 1), e = Ne(), t !== null && (Zr(t, 1, e), Fe(t, e));
        break;
      }
    }
    t = t.return;
  }
}
function Zm(e, t, n) {
  var r = e.pingCache;
  r !== null && r.delete(t), t = Ne(), e.pingedLanes |= e.suspendedLanes & n, ge === e && (xe & n) === n && (pe === 4 || pe === 3 && (xe & 130023424) === xe && 500 > ce() - Xs ? sn(e, 0) : Gs |= n), Fe(e, t);
}
function Vd(e, t) {
  t === 0 && (e.mode & 1 ? (t = kl, kl <<= 1, !(kl & 130023424) && (kl = 4194304)) : t = 1);
  var n = Ne();
  e = wt(e, t), e !== null && (Zr(e, t, n), Fe(e, n));
}
function Jm(e) {
  var t = e.memoizedState, n = 0;
  t !== null && (n = t.retryLane), Vd(e, n);
}
function qm(e, t) {
  var n = 0;
  switch (e.tag) {
    case 13:
      var r = e.stateNode, l = e.memoizedState;
      l !== null && (n = l.retryLane);
      break;
    case 19:
      r = e.stateNode;
      break;
    default:
      throw Error(S(314));
  }
  r !== null && r.delete(t), Vd(e, n);
}
var Hd;
Hd = function(e, t, n) {
  if (e !== null) if (e.memoizedProps !== t.pendingProps || Oe.current) We = !0;
  else {
    if (!(e.lanes & n) && !(t.flags & 128)) return We = !1, Bm(e, t, n);
    We = !!(e.flags & 131072);
  }
  else We = !1, te && t.flags & 1048576 && Xc(t, si, t.index);
  switch (t.lanes = 0, t.tag) {
    case 2:
      var r = t.type;
      Kl(e, t), e = t.pendingProps;
      var l = Un(t, Ee.current);
      Rn(t, n), l = Us(null, t, r, e, l, n);
      var i = Ks();
      return t.flags |= 1, typeof l == "object" && l !== null && typeof l.render == "function" && l.$$typeof === void 0 ? (t.tag = 1, t.memoizedState = null, t.updateQueue = null, De(r) ? (i = !0, ii(t)) : i = !1, t.memoizedState = l.state !== null && l.state !== void 0 ? l.state : null, Is(t), l.updater = Ni, t.stateNode = l, l._reactInternals = t, Go(t, r, e, n), t = Zo(null, t, r, !0, i, n)) : (t.tag = 0, te && i && Ps(t), Te(null, t, l, n), t = t.child), t;
    case 16:
      r = t.elementType;
      e: {
        switch (Kl(e, t), e = t.pendingProps, l = r._init, r = l(r._payload), t.type = r, l = t.tag = th(r), e = qe(r, e), l) {
          case 0:
            t = Yo(null, t, r, e, n);
            break e;
          case 1:
            t = yu(null, t, r, e, n);
            break e;
          case 11:
            t = gu(null, t, r, e, n);
            break e;
          case 14:
            t = vu(null, t, r, qe(r.type, e), n);
            break e;
        }
        throw Error(S(
          306,
          r,
          ""
        ));
      }
      return t;
    case 0:
      return r = t.type, l = t.pendingProps, l = t.elementType === r ? l : qe(r, l), Yo(e, t, r, l, n);
    case 1:
      return r = t.type, l = t.pendingProps, l = t.elementType === r ? l : qe(r, l), yu(e, t, r, l, n);
    case 3:
      e: {
        if (zd(t), e === null) throw Error(S(387));
        r = t.pendingProps, i = t.memoizedState, l = i.element, td(e, t), ci(t, r, null, n);
        var o = t.memoizedState;
        if (r = o.element, i.isDehydrated) if (i = { element: r, isDehydrated: !1, cache: o.cache, pendingSuspenseBoundaries: o.pendingSuspenseBoundaries, transitions: o.transitions }, t.updateQueue.baseState = i, t.memoizedState = i, t.flags & 256) {
          l = Qn(Error(S(423)), t), t = xu(e, t, r, n, l);
          break e;
        } else if (r !== l) {
          l = Qn(Error(S(424)), t), t = xu(e, t, r, n, l);
          break e;
        } else for (Me = $t(t.stateNode.containerInfo.firstChild), Re = t, te = !0, tt = null, n = qc(t, null, r, n), t.child = n; n; ) n.flags = n.flags & -3 | 4096, n = n.sibling;
        else {
          if (Kn(), r === l) {
            t = _t(e, t, n);
            break e;
          }
          Te(e, t, r, n);
        }
        t = t.child;
      }
      return t;
    case 5:
      return nd(t), e === null && Ho(t), r = t.type, l = t.pendingProps, i = e !== null ? e.memoizedProps : null, o = l.children, Bo(r, l) ? o = null : i !== null && Bo(r, i) && (t.flags |= 32), Nd(e, t), Te(e, t, o, n), t.child;
    case 6:
      return e === null && Ho(t), null;
    case 13:
      return Cd(e, t, n);
    case 4:
      return Ms(t, t.stateNode.containerInfo), r = t.pendingProps, e === null ? t.child = Vn(t, null, r, n) : Te(e, t, r, n), t.child;
    case 11:
      return r = t.type, l = t.pendingProps, l = t.elementType === r ? l : qe(r, l), gu(e, t, r, l, n);
    case 7:
      return Te(e, t, t.pendingProps, n), t.child;
    case 8:
      return Te(e, t, t.pendingProps.children, n), t.child;
    case 12:
      return Te(e, t, t.pendingProps.children, n), t.child;
    case 10:
      e: {
        if (r = t.type._context, l = t.pendingProps, i = t.memoizedProps, o = l.value, Z(ai, r._currentValue), r._currentValue = o, i !== null) if (lt(i.value, o)) {
          if (i.children === l.children && !Oe.current) {
            t = _t(e, t, n);
            break e;
          }
        } else for (i = t.child, i !== null && (i.return = t); i !== null; ) {
          var a = i.dependencies;
          if (a !== null) {
            o = i.child;
            for (var u = a.firstContext; u !== null; ) {
              if (u.context === r) {
                if (i.tag === 1) {
                  u = yt(-1, n & -n), u.tag = 2;
                  var d = i.updateQueue;
                  if (d !== null) {
                    d = d.shared;
                    var v = d.pending;
                    v === null ? u.next = u : (u.next = v.next, v.next = u), d.pending = u;
                  }
                }
                i.lanes |= n, u = i.alternate, u !== null && (u.lanes |= n), Qo(
                  i.return,
                  n,
                  t
                ), a.lanes |= n;
                break;
              }
              u = u.next;
            }
          } else if (i.tag === 10) o = i.type === t.type ? null : i.child;
          else if (i.tag === 18) {
            if (o = i.return, o === null) throw Error(S(341));
            o.lanes |= n, a = o.alternate, a !== null && (a.lanes |= n), Qo(o, n, t), o = i.sibling;
          } else o = i.child;
          if (o !== null) o.return = i;
          else for (o = i; o !== null; ) {
            if (o === t) {
              o = null;
              break;
            }
            if (i = o.sibling, i !== null) {
              i.return = o.return, o = i;
              break;
            }
            o = o.return;
          }
          i = o;
        }
        Te(e, t, l.children, n), t = t.child;
      }
      return t;
    case 9:
      return l = t.type, r = t.pendingProps.children, Rn(t, n), l = Xe(l), r = r(l), t.flags |= 1, Te(e, t, r, n), t.child;
    case 14:
      return r = t.type, l = qe(r, t.pendingProps), l = qe(r.type, l), vu(e, t, r, l, n);
    case 15:
      return Ed(e, t, t.type, t.pendingProps, n);
    case 17:
      return r = t.type, l = t.pendingProps, l = t.elementType === r ? l : qe(r, l), Kl(e, t), t.tag = 1, De(r) ? (e = !0, ii(t)) : e = !1, Rn(t, n), _d(t, r, l), Go(t, r, l, n), Zo(null, t, r, !0, e, n);
    case 19:
      return Pd(e, t, n);
    case 22:
      return Td(e, t, n);
  }
  throw Error(S(156, t.tag));
};
function Qd(e, t) {
  return xc(e, t);
}
function eh(e, t, n, r) {
  this.tag = e, this.key = n, this.sibling = this.child = this.return = this.stateNode = this.type = this.elementType = null, this.index = 0, this.ref = null, this.pendingProps = t, this.dependencies = this.memoizedState = this.updateQueue = this.memoizedProps = null, this.mode = r, this.subtreeFlags = this.flags = 0, this.deletions = null, this.childLanes = this.lanes = 0, this.alternate = null;
}
function be(e, t, n, r) {
  return new eh(e, t, n, r);
}
function qs(e) {
  return e = e.prototype, !(!e || !e.isReactComponent);
}
function th(e) {
  if (typeof e == "function") return qs(e) ? 1 : 0;
  if (e != null) {
    if (e = e.$$typeof, e === ys) return 11;
    if (e === xs) return 14;
  }
  return 2;
}
function Ht(e, t) {
  var n = e.alternate;
  return n === null ? (n = be(e.tag, t, e.key, e.mode), n.elementType = e.elementType, n.type = e.type, n.stateNode = e.stateNode, n.alternate = e, e.alternate = n) : (n.pendingProps = t, n.type = e.type, n.flags = 0, n.subtreeFlags = 0, n.deletions = null), n.flags = e.flags & 14680064, n.childLanes = e.childLanes, n.lanes = e.lanes, n.child = e.child, n.memoizedProps = e.memoizedProps, n.memoizedState = e.memoizedState, n.updateQueue = e.updateQueue, t = e.dependencies, n.dependencies = t === null ? null : { lanes: t.lanes, firstContext: t.firstContext }, n.sibling = e.sibling, n.index = e.index, n.ref = e.ref, n;
}
function Ql(e, t, n, r, l, i) {
  var o = 2;
  if (r = e, typeof e == "function") qs(e) && (o = 1);
  else if (typeof e == "string") o = 5;
  else e: switch (e) {
    case jn:
      return an(n.children, l, i, t);
    case vs:
      o = 8, l |= 8;
      break;
    case yo:
      return e = be(12, n, t, l | 2), e.elementType = yo, e.lanes = i, e;
    case xo:
      return e = be(13, n, t, l), e.elementType = xo, e.lanes = i, e;
    case ko:
      return e = be(19, n, t, l), e.elementType = ko, e.lanes = i, e;
    case nc:
      return Pi(n, l, i, t);
    default:
      if (typeof e == "object" && e !== null) switch (e.$$typeof) {
        case ec:
          o = 10;
          break e;
        case tc:
          o = 9;
          break e;
        case ys:
          o = 11;
          break e;
        case xs:
          o = 14;
          break e;
        case Lt:
          o = 16, r = null;
          break e;
      }
      throw Error(S(130, e == null ? e : typeof e, ""));
  }
  return t = be(o, n, t, l), t.elementType = e, t.type = r, t.lanes = i, t;
}
function an(e, t, n, r) {
  return e = be(7, e, r, t), e.lanes = n, e;
}
function Pi(e, t, n, r) {
  return e = be(22, e, r, t), e.elementType = nc, e.lanes = n, e.stateNode = { isHidden: !1 }, e;
}
function co(e, t, n) {
  return e = be(6, e, null, t), e.lanes = n, e;
}
function fo(e, t, n) {
  return t = be(4, e.children !== null ? e.children : [], e.key, t), t.lanes = n, t.stateNode = { containerInfo: e.containerInfo, pendingChildren: null, implementation: e.implementation }, t;
}
function nh(e, t, n, r, l) {
  this.tag = t, this.containerInfo = e, this.finishedWork = this.pingCache = this.current = this.pendingChildren = null, this.timeoutHandle = -1, this.callbackNode = this.pendingContext = this.context = null, this.callbackPriority = 0, this.eventTimes = Hi(0), this.expirationTimes = Hi(-1), this.entangledLanes = this.finishedLanes = this.mutableReadLanes = this.expiredLanes = this.pingedLanes = this.suspendedLanes = this.pendingLanes = 0, this.entanglements = Hi(0), this.identifierPrefix = r, this.onRecoverableError = l, this.mutableSourceEagerHydrationData = null;
}
function ea(e, t, n, r, l, i, o, a, u) {
  return e = new nh(e, t, n, a, u), t === 1 ? (t = 1, i === !0 && (t |= 8)) : t = 0, i = be(3, null, null, t), e.current = i, i.stateNode = e, i.memoizedState = { element: r, isDehydrated: n, cache: null, transitions: null, pendingSuspenseBoundaries: null }, Is(i), e;
}
function rh(e, t, n) {
  var r = 3 < arguments.length && arguments[3] !== void 0 ? arguments[3] : null;
  return { $$typeof: Sn, key: r == null ? null : "" + r, children: e, containerInfo: t, implementation: n };
}
function bd(e) {
  if (!e) return bt;
  e = e._reactInternals;
  e: {
    if (hn(e) !== e || e.tag !== 1) throw Error(S(170));
    var t = e;
    do {
      switch (t.tag) {
        case 3:
          t = t.stateNode.context;
          break e;
        case 1:
          if (De(t.type)) {
            t = t.stateNode.__reactInternalMemoizedMergedChildContext;
            break e;
          }
      }
      t = t.return;
    } while (t !== null);
    throw Error(S(171));
  }
  if (e.tag === 1) {
    var n = e.type;
    if (De(n)) return bc(e, n, t);
  }
  return t;
}
function Gd(e, t, n, r, l, i, o, a, u) {
  return e = ea(n, r, !0, e, l, i, o, a, u), e.context = bd(null), n = e.current, r = Ne(), l = Vt(n), i = yt(r, l), i.callback = t ?? null, Ut(n, i, l), e.current.lanes = l, Zr(e, l, r), Fe(e, r), e;
}
function Ai(e, t, n, r) {
  var l = t.current, i = Ne(), o = Vt(l);
  return n = bd(n), t.context === null ? t.context = n : t.pendingContext = n, t = yt(i, o), t.payload = { element: e }, r = r === void 0 ? null : r, r !== null && (t.callback = r), e = Ut(l, t, o), e !== null && (rt(e, l, o, i), Bl(e, l, o)), o;
}
function yi(e) {
  if (e = e.current, !e.child) return null;
  switch (e.child.tag) {
    case 5:
      return e.child.stateNode;
    default:
      return e.child.stateNode;
  }
}
function Cu(e, t) {
  if (e = e.memoizedState, e !== null && e.dehydrated !== null) {
    var n = e.retryLane;
    e.retryLane = n !== 0 && n < t ? n : t;
  }
}
function ta(e, t) {
  Cu(e, t), (e = e.alternate) && Cu(e, t);
}
function lh() {
  return null;
}
var Xd = typeof reportError == "function" ? reportError : function(e) {
  console.error(e);
};
function na(e) {
  this._internalRoot = e;
}
Li.prototype.render = na.prototype.render = function(e) {
  var t = this._internalRoot;
  if (t === null) throw Error(S(409));
  Ai(e, t, null, null);
};
Li.prototype.unmount = na.prototype.unmount = function() {
  var e = this._internalRoot;
  if (e !== null) {
    this._internalRoot = null;
    var t = e.containerInfo;
    pn(function() {
      Ai(null, e, null, null);
    }), t[kt] = null;
  }
};
function Li(e) {
  this._internalRoot = e;
}
Li.prototype.unstable_scheduleHydration = function(e) {
  if (e) {
    var t = Tc();
    e = { blockedOn: null, target: e, priority: t };
    for (var n = 0; n < Ot.length && t !== 0 && t < Ot[n].priority; n++) ;
    Ot.splice(n, 0, e), n === 0 && zc(e);
  }
};
function ra(e) {
  return !(!e || e.nodeType !== 1 && e.nodeType !== 9 && e.nodeType !== 11);
}
function Wi(e) {
  return !(!e || e.nodeType !== 1 && e.nodeType !== 9 && e.nodeType !== 11 && (e.nodeType !== 8 || e.nodeValue !== " react-mount-point-unstable "));
}
function Pu() {
}
function ih(e, t, n, r, l) {
  if (l) {
    if (typeof r == "function") {
      var i = r;
      r = function() {
        var d = yi(o);
        i.call(d);
      };
    }
    var o = Gd(t, r, e, 0, null, !1, !1, "", Pu);
    return e._reactRootContainer = o, e[kt] = o.current, Br(e.nodeType === 8 ? e.parentNode : e), pn(), o;
  }
  for (; l = e.lastChild; ) e.removeChild(l);
  if (typeof r == "function") {
    var a = r;
    r = function() {
      var d = yi(u);
      a.call(d);
    };
  }
  var u = ea(e, 0, !1, null, null, !1, !1, "", Pu);
  return e._reactRootContainer = u, e[kt] = u.current, Br(e.nodeType === 8 ? e.parentNode : e), pn(function() {
    Ai(t, u, n, r);
  }), u;
}
function Oi(e, t, n, r, l) {
  var i = n._reactRootContainer;
  if (i) {
    var o = i;
    if (typeof l == "function") {
      var a = l;
      l = function() {
        var u = yi(o);
        a.call(u);
      };
    }
    Ai(t, o, e, l);
  } else o = ih(n, t, e, l, r);
  return yi(o);
}
jc = function(e) {
  switch (e.tag) {
    case 3:
      var t = e.stateNode;
      if (t.current.memoizedState.isDehydrated) {
        var n = xr(t.pendingLanes);
        n !== 0 && (_s(t, n | 1), Fe(t, ce()), !(Q & 6) && (bn = ce() + 500, Yt()));
      }
      break;
    case 13:
      pn(function() {
        var r = wt(e, 1);
        if (r !== null) {
          var l = Ne();
          rt(r, e, 1, l);
        }
      }), ta(e, 1);
  }
};
Ss = function(e) {
  if (e.tag === 13) {
    var t = wt(e, 134217728);
    if (t !== null) {
      var n = Ne();
      rt(t, e, 134217728, n);
    }
    ta(e, 134217728);
  }
};
Ec = function(e) {
  if (e.tag === 13) {
    var t = Vt(e), n = wt(e, t);
    if (n !== null) {
      var r = Ne();
      rt(n, e, t, r);
    }
    ta(e, t);
  }
};
Tc = function() {
  return X;
};
Nc = function(e, t) {
  var n = X;
  try {
    return X = e, t();
  } finally {
    X = n;
  }
};
Po = function(e, t, n) {
  switch (t) {
    case "input":
      if (So(e, n), t = n.name, n.type === "radio" && t != null) {
        for (n = e; n.parentNode; ) n = n.parentNode;
        for (n = n.querySelectorAll("input[name=" + JSON.stringify("" + t) + '][type="radio"]'), t = 0; t < n.length; t++) {
          var r = n[t];
          if (r !== e && r.form === e.form) {
            var l = ji(r);
            if (!l) throw Error(S(90));
            lc(r), So(r, l);
          }
        }
      }
      break;
    case "textarea":
      oc(e, n);
      break;
    case "select":
      t = n.value, t != null && Dn(e, !!n.multiple, t, !1);
  }
};
pc = Ys;
mc = pn;
var oh = { usingClientEntryPoint: !1, Events: [qr, zn, ji, dc, fc, Ys] }, mr = { findFiberByHostInstance: rn, bundleType: 0, version: "18.3.1", rendererPackageName: "react-dom" }, sh = { bundleType: mr.bundleType, version: mr.version, rendererPackageName: mr.rendererPackageName, rendererConfig: mr.rendererConfig, overrideHookState: null, overrideHookStateDeletePath: null, overrideHookStateRenamePath: null, overrideProps: null, overridePropsDeletePath: null, overridePropsRenamePath: null, setErrorHandler: null, setSuspenseHandler: null, scheduleUpdate: null, currentDispatcherRef: St.ReactCurrentDispatcher, findHostInstanceByFiber: function(e) {
  return e = vc(e), e === null ? null : e.stateNode;
}, findFiberByHostInstance: mr.findFiberByHostInstance || lh, findHostInstancesForRefresh: null, scheduleRefresh: null, scheduleRoot: null, setRefreshHandler: null, getCurrentFiber: null, reconcilerVersion: "18.3.1-next-f1338f8080-20240426" };
if (typeof __REACT_DEVTOOLS_GLOBAL_HOOK__ < "u") {
  var Al = __REACT_DEVTOOLS_GLOBAL_HOOK__;
  if (!Al.isDisabled && Al.supportsFiber) try {
    ki = Al.inject(sh), ut = Al;
  } catch {
  }
}
$e.__SECRET_INTERNALS_DO_NOT_USE_OR_YOU_WILL_BE_FIRED = oh;
$e.createPortal = function(e, t) {
  var n = 2 < arguments.length && arguments[2] !== void 0 ? arguments[2] : null;
  if (!ra(t)) throw Error(S(200));
  return rh(e, t, null, n);
};
$e.createRoot = function(e, t) {
  if (!ra(e)) throw Error(S(299));
  var n = !1, r = "", l = Xd;
  return t != null && (t.unstable_strictMode === !0 && (n = !0), t.identifierPrefix !== void 0 && (r = t.identifierPrefix), t.onRecoverableError !== void 0 && (l = t.onRecoverableError)), t = ea(e, 1, !1, null, null, n, !1, r, l), e[kt] = t.current, Br(e.nodeType === 8 ? e.parentNode : e), new na(t);
};
$e.findDOMNode = function(e) {
  if (e == null) return null;
  if (e.nodeType === 1) return e;
  var t = e._reactInternals;
  if (t === void 0)
    throw typeof e.render == "function" ? Error(S(188)) : (e = Object.keys(e).join(","), Error(S(268, e)));
  return e = vc(t), e = e === null ? null : e.stateNode, e;
};
$e.flushSync = function(e) {
  return pn(e);
};
$e.hydrate = function(e, t, n) {
  if (!Wi(t)) throw Error(S(200));
  return Oi(null, e, t, !0, n);
};
$e.hydrateRoot = function(e, t, n) {
  if (!ra(e)) throw Error(S(405));
  var r = n != null && n.hydratedSources || null, l = !1, i = "", o = Xd;
  if (n != null && (n.unstable_strictMode === !0 && (l = !0), n.identifierPrefix !== void 0 && (i = n.identifierPrefix), n.onRecoverableError !== void 0 && (o = n.onRecoverableError)), t = Gd(t, null, e, 1, n ?? null, l, !1, i, o), e[kt] = t.current, Br(e), r) for (e = 0; e < r.length; e++) n = r[e], l = n._getVersion, l = l(n._source), t.mutableSourceEagerHydrationData == null ? t.mutableSourceEagerHydrationData = [n, l] : t.mutableSourceEagerHydrationData.push(
    n,
    l
  );
  return new Li(t);
};
$e.render = function(e, t, n) {
  if (!Wi(t)) throw Error(S(200));
  return Oi(null, e, t, !1, n);
};
$e.unmountComponentAtNode = function(e) {
  if (!Wi(e)) throw Error(S(40));
  return e._reactRootContainer ? (pn(function() {
    Oi(null, null, e, !1, function() {
      e._reactRootContainer = null, e[kt] = null;
    });
  }), !0) : !1;
};
$e.unstable_batchedUpdates = Ys;
$e.unstable_renderSubtreeIntoContainer = function(e, t, n, r) {
  if (!Wi(n)) throw Error(S(200));
  if (e == null || e._reactInternals === void 0) throw Error(S(38));
  return Oi(e, t, n, !1, r);
};
$e.version = "18.3.1-next-f1338f8080-20240426";
function Yd() {
  if (!(typeof __REACT_DEVTOOLS_GLOBAL_HOOK__ > "u" || typeof __REACT_DEVTOOLS_GLOBAL_HOOK__.checkDCE != "function"))
    try {
      __REACT_DEVTOOLS_GLOBAL_HOOK__.checkDCE(Yd);
    } catch (e) {
      console.error(e);
    }
}
Yd(), Yu.exports = $e;
var ah = Yu.exports, Zd, Au = ah;
Zd = Au.createRoot, Au.hydrateRoot;
function tl(e) {
  return e.replace(/\/+$/, "");
}
async function Di(e, t) {
  let n = "";
  try {
    n = await e.text();
  } catch {
    n = "";
  }
  const r = new Error(`${t} failed with ${e.status}${n ? `: ${n.slice(0, 500)}` : ""}`);
  return r.status = e.status, r.body = n, r;
}
function he(e) {
  return e && typeof e == "object" && !Array.isArray(e) ? e : {};
}
function uh(e) {
  const t = he(e), n = [
    t.config,
    t.client,
    t.data,
    t.result,
    t.item,
    t
  ];
  for (const r of n) {
    const l = he(r);
    if (Object.keys(l).length > 0) return l;
  }
  return t;
}
function I(e, t = "") {
  return e == null ? t : String(e);
}
function nl(e, t = 0) {
  const n = Number(e);
  return Number.isFinite(n) ? n : t;
}
function Xr(e, t = !1) {
  return typeof e == "boolean" ? e : typeof e == "number" ? e === 1 : typeof e == "string" ? ["1", "true", "yes", "ja", "on"].includes(e.toLowerCase()) : t;
}
function Ze(e) {
  if (Array.isArray(e)) return e;
  if (typeof e == "string") {
    const t = e.trim();
    if (!t) return [];
    try {
      const n = JSON.parse(t), r = Ze(n);
      if (r.length > 0) return r;
    } catch {
    }
    return t.split(/[;,\n]/).map((n) => n.trim()).filter(Boolean);
  }
  if (e && typeof e == "object") {
    const t = e, n = Object.keys(t).filter((r) => /^\d+$/.test(r));
    if (n.length > 0)
      return n.sort((r, l) => Number(r) - Number(l)).map((r) => t[r]).filter((r) => r != null && String(r).trim() !== "");
    for (const r of ["items", "data", "values", "list", "results"]) {
      const l = Ze(t[r]);
      if (l.length > 0) return l;
    }
  }
  return [];
}
function hr(e, t) {
  for (const n of t) {
    const r = Ze(e[n]);
    if (r.length > 0) return r;
  }
  return [];
}
function ch(e) {
  const t = [];
  for (const n of Ze(e)) {
    const r = he(n), l = nl(r.id, NaN), i = I(r.name ?? r.title, "");
    !Number.isFinite(l) || !i || t.push({
      id: l,
      name: i,
      slug: typeof r.slug == "string" ? r.slug : void 0,
      icon: typeof r.icon == "string" ? r.icon : void 0
    });
  }
  return t;
}
function dh(e) {
  const t = he(e), n = I(t.value ?? t.slug ?? (t.id !== void 0 ? String(t.id) : ""), "").trim(), r = I(t.title ?? t.name, "").trim();
  if (!n || !r) return;
  const l = t.numericValue ?? t.numeric_value, i = l != null ? nl(l, NaN) : NaN;
  return {
    value: n,
    title: r,
    text: I(t.text ?? t.description, "").trim() || void 0,
    icon: I(t.icon, "").trim() || void 0,
    imageUrl: I(t.imageUrl ?? t.image_url, "").trim() || void 0,
    numericValue: Number.isFinite(i) ? i : void 0,
    id: typeof t.id == "number" ? t.id : void 0,
    optionId: typeof t.optionId == "number" ? t.optionId : void 0
  };
}
function fh(e) {
  const t = he(e), n = I(t.answerKey ?? t.answer_key, "").trim(), r = I(t.title, "").trim();
  if (!n || !r) return;
  const l = I(t.questionType ?? t.question_type, "generic"), i = I(t.fieldType ?? t.field_type, "").trim(), o = Ze(t.options).map(dh).filter((a) => !!a);
  return {
    id: typeof t.id == "number" ? t.id : void 0,
    answerKey: n,
    title: r,
    helpText: I(t.helpText ?? t.help_text, "").trim() || null,
    questionType: l,
    multiSelect: Xr(t.multiSelect ?? t.multi_select, !1),
    fieldType: i || null,
    required: Xr(t.required, !1),
    dependsOnAnswerKey: I(t.dependsOnAnswerKey ?? t.depends_on_answer_key, "").trim() || null,
    dependsOnValue: I(t.dependsOnValue ?? t.depends_on_value, "").trim() || null,
    options: o
  };
}
function ph(e) {
  const t = [];
  for (const n of Ze(e)) {
    const r = he(n), l = I(r.key ?? r.stepKey ?? r.step_key, "").trim(), i = I(r.label ?? r.title, "").trim();
    !l || !i || t.push({
      id: typeof r.id == "number" ? r.id : void 0,
      key: l,
      label: i,
      type: I(r.type, "questions"),
      questions: Ze(r.questions).map(fh).filter((o) => !!o)
    });
  }
  return t;
}
async function po(e, t) {
  if (!e) {
    const a = new Error("No apiBaseUrl configured");
    throw a.status = 0, a;
  }
  const n = `${tl(e)}/api/tfd-partner-wizard/config/${encodeURIComponent(t)}`, r = await fetch(n, {
    method: "GET",
    credentials: "omit",
    headers: {
      Accept: "application/json"
    }
  });
  if (!r.ok)
    throw await Di(r, "Config request");
  const l = await r.json(), i = uh(l), o = I(i.intro ?? i.introText ?? i.description, "Finde heraus, welches Partner-Modell und welche Tool-Richtung zu dir passt.");
  return {
    clientId: I(i.clientId ?? i.client_id ?? t, t),
    name: I(i.name, ""),
    headline: I(i.headline ?? i.title, "Chiptuning Händler werden"),
    intro: o,
    introText: o,
    primaryColor: I(i.primaryColor ?? i.primary_color, "#E31E24"),
    theme: I(i.theme, "light"),
    toolRequired: Xr(i.toolRequired ?? i.tool_required, !0),
    defaultVehiclePrice: nl(i.defaultVehiclePrice ?? i.default_vehicle_price, 0),
    enabledVehicleCategories: ch(
      hr(i, ["enabledVehicleCategories", "enabled_vehicle_categories", "vehicleCategories", "vehicle_categories", "vehicles"])
    ),
    enabledServices: hr(i, ["enabledServices", "enabled_services", "services"]),
    currentToolOptions: hr(i, ["currentToolOptions", "current_tool_options", "toolOptions", "tool_options", "currentTools", "current_tools"]),
    customLabels: i.customLabels ?? i.custom_labels ?? {},
    labels: mh(i.labels),
    privacyNotice: I(
      i.privacyNotice ?? i.privacy_notice,
      "Mit dem Absenden erklärst du dich einverstanden, dass deine Angaben zur Bearbeitung der Anfrage gespeichert werden und wir dich kontaktieren."
    ),
    toolDisclaimer: I(i.toolDisclaimer ?? i.tool_disclaimer, ""),
    ctaLabel: I(i.ctaLabel ?? i.cta_label, "Anfrage senden"),
    contactTarget: I(i.contactTarget ?? i.contact_target, ""),
    tools: hr(i, ["tools", "toolRecommendations", "tool_recommendations", "recommendedTools"]),
    packages: hr(i, ["packages", "partnerPackages", "partner_packages"]),
    steps: ph(i.steps),
    appointment: kh(i.appointment),
    raw: l
  };
}
function mh(e) {
  const t = {};
  for (const [n, r] of Object.entries(he(e)))
    typeof r == "string" && (t[n] = r);
  return t;
}
async function rl(e, t, n, r, l) {
  var a;
  const i = await fetch(`${tl(e)}/api/tfd-partner-wizard/admin/${t}`, {
    method: n,
    credentials: "same-origin",
    // Abgelaufene Session leitet zum Login um – das darf nicht als Erfolg gelten.
    redirect: "manual",
    headers: {
      Accept: "application/json",
      ...l !== void 0 ? { "Content-Type": "application/json" } : {},
      "X-CSRF-Token": r
    },
    body: l !== void 0 ? JSON.stringify(l) : void 0
  });
  if (i.type === "opaqueredirect" || i.status === 0)
    throw new Error("Speichern fehlgeschlagen: Sitzung abgelaufen. Bitte im Admin neu einloggen und die Seite neu laden.");
  const o = await i.json().catch(() => null);
  if (!i.ok || !(o != null && o.ok)) {
    let u = `Fehlgeschlagen (${i.status})`;
    (a = o == null ? void 0 : o.errors) != null && a.length ? u += `: ${o.errors.map((v) => typeof v == "string" ? v : v.error).join(" · ")}` : o != null && o.error ? u += `: ${o.error}` : i.ok && (u = "Fehlgeschlagen: unerwartete Antwort vom Server.");
    const d = new Error(u);
    throw d.status = i.status, d;
  }
  return o;
}
async function hh(e, t, n, r) {
  await rl(e, `texts/${encodeURIComponent(t)}`, "PATCH", n, { changes: r });
}
async function gh(e, t, n, r) {
  await rl(e, `questions/${encodeURIComponent(t)}`, "POST", n, r);
}
async function vh(e, t, n, r) {
  await rl(e, `questions/${encodeURIComponent(t)}/${r}`, "DELETE", n);
}
async function yh(e, t, n, r, l) {
  await rl(e, `questions/${encodeURIComponent(t)}/${r}/options`, "POST", n, l);
}
async function xh(e, t, n, r) {
  await rl(e, `options/${encodeURIComponent(t)}/${r}`, "DELETE", n);
}
function kh(e) {
  const t = he(e), n = Xr(t.enabled, !1);
  return {
    enabled: n,
    required: n && Xr(t.required, !1),
    title: I(t.title, "Beratungstermin"),
    durationMinutes: nl(t.durationMinutes, 30),
    timezone: I(t.timezone, "Europe/Berlin")
  };
}
async function wh(e, t) {
  if (!e)
    return [];
  const n = `${tl(e)}/api/tfd-partner-wizard/appointments/${encodeURIComponent(t)}`, r = await fetch(n, {
    method: "GET",
    credentials: "omit",
    cache: "no-store",
    headers: {
      Accept: "application/json"
    }
  });
  if (!r.ok)
    throw await Di(r, "Appointment request");
  const l = he(await r.json());
  return Ze(l.days).map((i) => {
    const o = he(i);
    return {
      date: I(o.date),
      weekday: nl(o.weekday),
      slots: Ze(o.slots).map((a) => {
        const u = he(a);
        return {
          start: I(u.start),
          end: I(u.end),
          time: I(u.time)
        };
      }).filter((a) => a.start !== "")
    };
  }).filter((i) => i.date !== "" && i.slots.length > 0);
}
async function _h(e, t) {
  if (!e)
    throw new Error("No apiBaseUrl configured");
  const n = `${tl(e)}/api/tfd-partner-wizard/recommend`, r = await fetch(n, {
    method: "POST",
    credentials: "omit",
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json"
    },
    body: JSON.stringify(t)
  });
  if (!r.ok)
    throw await Di(r, "Recommendation request");
  const l = await r.json();
  return Nh(l);
}
async function Sh(e, t) {
  if (!e)
    throw new Error("No apiBaseUrl configured");
  const n = `${tl(e)}/api/tfd-partner-wizard/leads`, r = await fetch(n, {
    method: "POST",
    credentials: "omit",
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json"
    },
    body: JSON.stringify(t)
  });
  if (!r.ok)
    throw await Di(r, "Lead request");
  try {
    return await r.json();
  } catch {
    return null;
  }
}
function jh(e) {
  return Ze(e).map((t) => {
    if (typeof t == "string") return t.trim();
    const n = he(t);
    return I(n.name ?? n.title ?? n.label ?? n.text ?? n.description).trim();
  }).filter(Boolean);
}
function Jd(e) {
  const t = he(e), n = I(t.title).trim();
  if (n)
    return {
      uid: typeof t.uid == "number" ? t.uid : void 0,
      title: n,
      sku: typeof t.sku == "string" ? t.sku : void 0,
      price: t.price !== void 0 && t.price !== null ? String(t.price) : void 0,
      specialPrice: t.specialPrice !== void 0 && t.specialPrice !== null ? String(t.specialPrice) : void 0,
      slug: typeof t.slug == "string" ? t.slug : void 0,
      imageUrl: I(t.imageUrl ?? t.image_url).trim() || void 0
    };
}
function Eh(e) {
  const t = [];
  return Ze(e).forEach((n) => {
    const r = Jd(n);
    r && t.push(r);
  }), t;
}
function Th(e) {
  const t = [];
  return Ze(e).forEach((n, r) => {
    if (typeof n == "string") {
      const u = n.trim();
      u && t.push({ key: `tool-${r}`, name: u });
      return;
    }
    const l = he(n), i = I(l.name ?? l.title ?? l.label).trim();
    if (!i) return;
    const o = Jd(l.product), a = I(l.imageUrl ?? l.image_url).trim() || (o == null ? void 0 : o.imageUrl);
    t.push({
      key: I(l.key ?? l.toolKey ?? `tool-${r}`),
      name: i,
      description: I(l.description ?? l.text, "").trim() || void 0,
      level: typeof l.level == "string" ? l.level : void 0,
      imageUrl: a,
      product: o,
      fromCombination: l.fromCombination === !0
    });
  }), t;
}
function Nh(e) {
  const t = he(e), n = he(t.recommendation), r = he(t.result), l = Object.keys(n).length > 0 ? n : Object.keys(r).length > 0 ? r : t, i = he(l.package ?? l.recommendedPackage ?? l.packageData ?? l.recommended_package), o = l.packageName ?? l.packageTitle ?? l.package_title ?? l.recommendedPackageTitle ?? l.recommended_package_title ?? l.title ?? l.name ?? i.name ?? i.title ?? i.packageTitle ?? "Partner Empfehlung", a = l.packageKey ?? l.package_key ?? l.key ?? l.slug ?? i.key ?? i.slug ?? I(o).toLowerCase().replace(/[^a-z0-9]+/gi, "-"), u = jh(
    l.bullets ?? l.items ?? l.benefits ?? l.packageFeatures ?? l.package_features ?? l.features ?? i.bullets ?? i.benefits ?? i.features ?? []
  ), d = {}, v = l.packageFeatureItems ?? l.package_feature_items ?? i.featureItems;
  if (Array.isArray(v)) {
    for (const N of v)
      if (N && typeof N == "object") {
        const H = N, p = I(H.title), c = I(H.icon);
        p && c && (d[p] = c);
      }
  }
  const h = Th(
    l.recommendedTools ?? l.recommended_tools ?? l.tools ?? l.toolRecommendations ?? l.tool_recommendations ?? []
  ), g = Eh(
    l.recommendedProducts ?? l.recommended_products ?? []
  ), j = I(l.status ?? l.recommendationStatus ?? l.recommendation_status, "ready") === "tool_required" || l.toolRequired === !0 ? "tool_required" : "ready";
  return {
    status: j,
    packageKey: I(a),
    packageName: I(o),
    leadStatus: j === "tool_required" ? "tool_consulting" : "new_partner_lead",
    cta: I(
      l.cta ?? l.ctaLabel ?? l.cta_label ?? l.nextStep ?? l.next_step ?? i.ctaLabel,
      j === "tool_required" ? "Tool-Beratung anfragen" : "Anfrage senden"
    ),
    summary: I(
      l.summary ?? l.packageText ?? l.package_text ?? l.shortDescription ?? l.description ?? i.shortDescription ?? i.description,
      "Auf Basis deiner Angaben bereiten wir die passende Empfehlung vor."
    ),
    bullets: u,
    bulletIcons: d,
    recommendedTools: h,
    recommendedProducts: g,
    toolDirection: I(l.toolDirection ?? l.tool_direction, ""),
    disclaimer: I(l.disclaimer ?? l.toolDisclaimer ?? l.tool_disclaimer, ""),
    raw: e
  };
}
const zh = {
  "header.eyebrow": {
    group: "Kopfbereich",
    label: "Kleine Überschrift über der Headline",
    default: "Händler werden"
  },
  "nav.back": {
    group: "Navigation",
    label: "Button Zurück",
    default: "Zurück"
  },
  "nav.next": {
    group: "Navigation",
    label: "Button Weiter",
    default: "Weiter"
  },
  "nav.sending": {
    group: "Navigation",
    label: "Button während des Sendens",
    default: "Senden..."
  },
  "vehicles.selectAll": {
    group: "Fragen",
    label: "Fahrzeuge: Alle auswählen",
    default: "Alle auswählen"
  },
  "vehicles.deselectAll": {
    group: "Fragen",
    label: "Fahrzeuge: Alle abwählen",
    default: "Alle abwählen"
  },
  "summary.title": {
    group: "Seitenleiste",
    label: "Box „Deine Angaben“: Titel",
    default: "Deine Angaben"
  },
  "summary.tool": {
    group: "Seitenleiste",
    label: "Deine Angaben: Tool",
    default: "Tool:"
  },
  "summary.vehicles": {
    group: "Seitenleiste",
    label: "Deine Angaben: Fahrzeuge",
    default: "Fahrzeuge:"
  },
  "summary.services": {
    group: "Seitenleiste",
    label: "Deine Angaben: Leistungen",
    default: "Leistungen:"
  },
  "summary.website": {
    group: "Seitenleiste",
    label: "Deine Angaben: Website",
    default: "Website:"
  },
  "promo.websiteTitle": {
    group: "Seitenleiste",
    label: "Box Website-Empfehlung: Titel",
    default: "Website-Empfehlung"
  },
  "selected.title": {
    group: "Seitenleiste",
    label: "Box „Ausgewählte Produkte“: Titel",
    default: "Ausgewählte Produkte"
  },
  "selected.positionSingular": {
    group: "Seitenleiste",
    label: "Ausgewählte Produkte: Einzahl",
    default: "Position"
  },
  "selected.positionPlural": {
    group: "Seitenleiste",
    label: "Ausgewählte Produkte: Mehrzahl",
    default: "Positionen"
  },
  "selected.total": {
    group: "Seitenleiste",
    label: "Ausgewählte Produkte: Summe",
    default: "Summe:"
  },
  "selected.empty": {
    group: "Seitenleiste",
    label: "Ausgewählte Produkte: leer (Empfehlungs-Schritt)",
    default: "Wähle ein oder mehrere passende Tools aus. Die Auswahl wird mit deiner Anfrage übergeben.",
    multiline: !0
  },
  "selected.emptyContact": {
    group: "Seitenleiste",
    label: "Ausgewählte Produkte: leer (Kontakt-Schritt)",
    default: "Keine Produkte ausgewählt. Du kannst im vorherigen Schritt passende Tools auswählen.",
    multiline: !0
  },
  "product.details": {
    group: "Seitenleiste",
    label: "Button Details",
    default: "Details"
  },
  "toolAd.eyebrow": {
    group: "Seitenleiste",
    label: "Tool-Box: kleine Überschrift",
    default: "Tool Werbung"
  },
  "toolAd.title": {
    group: "Seitenleiste",
    label: "Tool-Box: Titel",
    default: "Passendes Leseschreibtool"
  },
  "toolAd.text": {
    group: "Seitenleiste",
    label: "Tool-Box: Text",
    default: "Für den Händlerstart brauchst du ein unterstütztes Tool. Wir prüfen Protokolle und Fahrzeugbereiche.",
    multiline: !0
  },
  "toolAd.needAnswers": {
    group: "Seitenleiste",
    label: "Tool-Box: Hinweis ohne Antworten",
    default: "Beantworte Fahrzeuge und Tool-Status, um passende Tools zu sehen.",
    multiline: !0
  },
  "toolAd.loading": {
    group: "Seitenleiste",
    label: "Tool-Box: lädt",
    default: "Empfehlung wird aus dem Backend geladen..."
  },
  "toolAd.matchBadge": {
    group: "Seitenleiste",
    label: "Tool-Box: Badge passend",
    default: "Passt zu deiner Auswahl"
  },
  "toolAd.empty": {
    group: "Seitenleiste",
    label: "Tool-Box: keine Empfehlung",
    default: "Für diese Fahrzeugauswahl ist noch keine passende Tool-Empfehlung hinterlegt.",
    multiline: !0
  },
  "product.view": {
    group: "Seitenleiste",
    label: "Button Produkt ansehen",
    default: "Produkt ansehen"
  },
  "price.disclaimer": {
    group: "Allgemein",
    label: "Preis-Hinweis",
    default: "* Preise netto, zzgl. gesetzl. MwSt."
  },
  "recommendation.eyebrow": {
    group: "Empfehlung",
    label: "Kleine Überschrift",
    default: "Deine Empfehlung"
  },
  "recommendation.toolsTitle": {
    group: "Empfehlung",
    label: "Bereich Passende Tools",
    default: "Passende Tools"
  },
  "recommendation.loading": {
    group: "Empfehlung",
    label: "Lädt",
    default: "Wird geladen..."
  },
  "recommendation.select": {
    group: "Empfehlung",
    label: "Button Auswählen",
    default: "Auswählen"
  },
  "recommendation.selected": {
    group: "Empfehlung",
    label: "Button Ausgewählt",
    default: "Ausgewählt"
  },
  "recommendation.exactMatch": {
    group: "Empfehlung",
    label: "Hinweis exakt passend",
    default: "Passt exakt zu deiner Auswahl"
  },
  "recommendation.noTools": {
    group: "Empfehlung",
    label: "Keine Tool-Empfehlung",
    default: "Für diese Auswahl ist noch keine passende Tool-Empfehlung hinterlegt.",
    multiline: !0
  },
  "recommendation.productsTitle": {
    group: "Empfehlung",
    label: "Bereich Produktempfehlungen",
    default: "Produktempfehlungen"
  },
  "recommendation.extrasTitle": {
    group: "Empfehlung",
    label: "Bereich Mit drin",
    default: "Mit drin"
  },
  "recommendation.extraApi": {
    group: "Empfehlung",
    label: "Mit drin: fester Eintrag (leer = ausblenden)",
    default: "Fahrzeugdatenbank API für 1 Jahr mit drin"
  },
  "modal.eyebrow": {
    group: "Produkt-Popup",
    label: "Kleine Überschrift",
    default: "Produktdetails"
  },
  "modal.sku": {
    group: "Produkt-Popup",
    label: "SKU",
    default: "SKU"
  },
  "modal.level": {
    group: "Produkt-Popup",
    label: "Tool-Level",
    default: "Tool-Level"
  },
  "modal.match": {
    group: "Produkt-Popup",
    label: "Empfehlung",
    default: "Empfehlung"
  },
  "modal.exact": {
    group: "Produkt-Popup",
    label: "Exakt passend",
    default: "Exakt passend"
  },
  "modal.fit": {
    group: "Produkt-Popup",
    label: "Passend",
    default: "Passend"
  },
  "modal.add": {
    group: "Produkt-Popup",
    label: "Button hinzufügen",
    default: "Zur Auswahl hinzufügen"
  },
  "modal.remove": {
    group: "Produkt-Popup",
    label: "Button entfernen",
    default: "Aus Auswahl entfernen"
  },
  "contact.title": {
    group: "Kontakt",
    label: "Überschrift",
    default: "Kontakt aufnehmen"
  },
  "contact.lead": {
    group: "Kontakt",
    label: "Einleitung",
    default: "Sende uns deine Angaben. Wir prüfen dein Partner-Modell und melden uns mit der passenden Empfehlung.",
    multiline: !0
  },
  "contact.selectPlaceholder": {
    group: "Kontakt",
    label: "Auswahlfeld: Platzhalter",
    default: "Bitte wählen"
  },
  "appointment.choose": {
    group: "Termin",
    label: "Überschrift ({title} = Termin-Titel)",
    default: "{title} wählen"
  },
  "appointment.optional": {
    group: "Termin",
    label: "Zusatz optional",
    default: "(optional)"
  },
  "appointment.meta": {
    group: "Termin",
    label: "Dauer/Zeitzone ({duration}, {timezone})",
    default: "{duration} Minuten · Zeiten in {timezone}"
  },
  "appointment.booked": {
    group: "Termin",
    label: "Gebucht ({date})",
    default: "Gebucht: {date} Uhr"
  },
  "appointment.selected": {
    group: "Termin",
    label: "Gewählt ({date})",
    default: "Gewählt: {date} Uhr"
  },
  "appointment.loading": {
    group: "Termin",
    label: "Termine laden",
    default: "Freie Termine werden geladen …"
  },
  "appointment.loadError": {
    group: "Termin",
    label: "Fehler beim Laden",
    default: "Freie Termine konnten nicht geladen werden."
  },
  "appointment.empty": {
    group: "Termin",
    label: "Keine Termine frei",
    default: "Aktuell sind keine freien Termine verfügbar. Wir melden uns bei dir.",
    multiline: !0
  },
  "send.success": {
    group: "Meldungen",
    label: "Gesendet",
    default: "Anfrage wurde gespeichert. Wir melden uns mit der passenden Empfehlung.",
    multiline: !0
  },
  "send.successAppointment": {
    group: "Meldungen",
    label: "Gesendet mit Termin ({date})",
    default: "Anfrage wurde gespeichert. Dein Termin am {date} Uhr ist eingetragen.",
    multiline: !0
  },
  "send.slotTaken": {
    group: "Meldungen",
    label: "Termin inzwischen vergeben",
    default: "Der gewählte Termin ist leider gerade vergeben worden. Bitte wähle einen anderen Termin.",
    multiline: !0
  },
  "send.error": {
    group: "Meldungen",
    label: "Senden fehlgeschlagen ({message})",
    default: "Anfrage konnte nicht gesendet werden: {message}",
    multiline: !0
  }
}, Gn = zh, Lu = Object.fromEntries(
  Object.entries(Gn).map(([e, t]) => [e, t.default])
);
function qd(e, t) {
  return t ? e.replace(/\{(\w+)\}/g, (n, r) => r in t ? String(t[r]) : n) : e;
}
function Xn(e) {
  return e.target === "label" ? `label:${e.key}` : e.target === "client" ? `client:${e.field}` : `${e.target}:${e.id}:${e.field}`;
}
const ef = C.createContext({
  enabled: !1,
  t: (e, t) => {
    var n;
    return qd(((n = Gn[e]) == null ? void 0 : n.default) ?? e, t);
  },
  raw: (e) => {
    var t;
    return ((t = Gn[e]) == null ? void 0 : t.default) ?? e;
  },
  pending: {},
  open: () => {
  }
}), Ch = ef.Provider;
function la() {
  return C.useContext(ef);
}
function ia(e, t, n) {
  return {
    className: ["tfdEdit__text", t ? "tfdEdit__text--pending" : "", n ?? ""].filter(Boolean).join(" "),
    role: "button",
    tabIndex: 0,
    title: "Klicken zum Bearbeiten",
    onClick: (r) => {
      r.preventDefault(), r.stopPropagation(), e();
    },
    onKeyDown: (r) => {
      (r.key === "Enter" || r.key === " ") && (r.preventDefault(), r.stopPropagation(), e());
    }
  };
}
function tf({ text: e, onOpen: t, isPending: n }) {
  return /* @__PURE__ */ s.jsxs(s.Fragment, { children: [
    /* @__PURE__ */ s.jsx("span", { className: ["tfdEdit__plain", n ? "tfdEdit__plain--pending" : ""].filter(Boolean).join(" "), children: e }),
    /* @__PURE__ */ s.jsx("span", { ...ia(t, n, "tfdEdit__pencil"), title: "Text bearbeiten", "aria-label": "Text bearbeiten", children: /* @__PURE__ */ s.jsx("svg", { viewBox: "0 0 24 24", "aria-hidden": "true", focusable: "false", children: /* @__PURE__ */ s.jsx("path", { d: "M4 20h4L18.5 9.5l-4-4L4 16v4zM14.5 5.5l4 4" }) }) })
  ] });
}
function O({ k: e, vars: t, pencil: n }) {
  const r = la(), l = r.t(e, t);
  if (!r.enabled) return /* @__PURE__ */ s.jsx(s.Fragment, { children: l });
  const i = Gn[e], o = Xn({ target: "label", key: e }) in r.pending, a = () => r.open({
    target: { target: "label", key: e },
    title: i ? `${i.group}: ${i.label}` : e,
    current: r.raw(e),
    defaultValue: i == null ? void 0 : i.default,
    multiline: i == null ? void 0 : i.multiline,
    nullable: !0
  }), u = l || /* @__PURE__ */ s.jsx("em", { className: "tfdEdit__empty", children: "(leer)" });
  return n ? /* @__PURE__ */ s.jsx(tf, { text: u, onOpen: a, isPending: o }) : /* @__PURE__ */ s.jsx("span", { ...ia(a, o), children: u });
}
const Ph = /* @__PURE__ */ new Set(["P", "BR", "STRONG", "B", "EM", "I", "U", "UL", "OL", "LI"]), Ah = /* @__PURE__ */ new Set(["SCRIPT", "STYLE", "IFRAME", "OBJECT", "EMBED", "TEMPLATE", "NOSCRIPT"]);
function mo(e) {
  return e.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
}
function Lh(e) {
  return /<\/?(p|br|strong|b|em|i|u|ul|ol|li)\b/i.test(e);
}
function us(e) {
  const t = e ?? "";
  if (!Lh(t)) return mo(t).replace(/\r?\n/g, "<br>");
  if (typeof DOMParser > "u") return mo(t.replace(/<[^>]*>/g, ""));
  const r = new DOMParser().parseFromString(`<div>${t}</div>`, "text/html").body.firstElementChild;
  if (!r) return "";
  const l = (i) => {
    if (i.nodeType === Node.TEXT_NODE) return mo(i.textContent ?? "");
    if (i.nodeType !== Node.ELEMENT_NODE) return "";
    const o = i;
    if (Ah.has(o.tagName)) return "";
    const a = Array.from(o.childNodes).map(l).join("");
    if (!Ph.has(o.tagName)) return a;
    const u = o.tagName.toLowerCase();
    return u === "br" ? "<br>" : `<${u}>${a}</${u}>`;
  };
  return Array.from(r.childNodes).map(l).join("");
}
function Wh(e) {
  return e.replace(/<[^>]*>/g, "").replace(/&nbsp;|\u00a0/g, " ").trim() === "";
}
function Wu({ value: e, className: t }) {
  return e ? /* @__PURE__ */ s.jsx("span", { className: ["tfdRich", t ?? ""].filter(Boolean).join(" "), dangerouslySetInnerHTML: { __html: us(e) } }) : null;
}
function ae({
  target: e,
  value: t,
  title: n,
  multiline: r,
  nullable: l,
  pencil: i,
  rich: o
}) {
  const a = la();
  if (!a.enabled || !e) return o ? /* @__PURE__ */ s.jsx(Wu, { value: t }) : /* @__PURE__ */ s.jsx(s.Fragment, { children: t ?? "" });
  const u = a.pending[Xn(e)], d = u ? u.value : t, v = () => a.open({
    target: e,
    title: n,
    current: d ?? "",
    multiline: r,
    nullable: l,
    rich: o
  }), h = d ? o ? /* @__PURE__ */ s.jsx(Wu, { value: d }) : d : /* @__PURE__ */ s.jsx("em", { className: "tfdEdit__empty", children: "(leer – klicken zum Ausfüllen)" });
  return i ? /* @__PURE__ */ s.jsx(tf, { text: h, onOpen: v, isPending: !!u }) : /* @__PURE__ */ s.jsx("span", { ...ia(v, !!u), children: h });
}
function Oh({
  request: e,
  onApply: t,
  onClose: n
}) {
  const [r, l] = C.useState(e.current), i = C.useRef(null), o = e.multiline || e.current.length > 80 || e.current.includes(`
`), a = e.rich ? Wh(r) : r.trim() === "", u = e.nullable || !a;
  C.useEffect(() => {
    var h, g;
    e.rich || ((h = i.current) == null || h.focus(), (g = i.current) == null || g.select());
  }, [e.rich]);
  const d = () => {
    u && t(a ? e.target.target === "label" ? "" : null : r);
  }, v = (h) => {
    h.key === "Escape" ? (h.stopPropagation(), n()) : h.key === "Enter" && (!o || h.metaKey || h.ctrlKey) && (h.preventDefault(), d());
  };
  return /* @__PURE__ */ s.jsx("div", { className: "tfdEdit__backdrop", role: "presentation", onClick: n, children: /* @__PURE__ */ s.jsxs("div", { className: "tfdEdit__dialog", role: "dialog", "aria-modal": "true", "aria-label": "Text bearbeiten", onClick: (h) => h.stopPropagation(), children: [
    /* @__PURE__ */ s.jsx("span", { className: "tfdEdit__dialogTitle", children: e.title }),
    e.rich ? /* @__PURE__ */ s.jsx(Dh, { initial: e.current, onChange: l, onKeyDown: v }) : o ? /* @__PURE__ */ s.jsx(
      "textarea",
      {
        ref: (h) => {
          i.current = h;
        },
        value: r,
        rows: 5,
        onChange: (h) => l(h.target.value),
        onKeyDown: v
      }
    ) : /* @__PURE__ */ s.jsx(
      "input",
      {
        ref: (h) => {
          i.current = h;
        },
        type: "text",
        value: r,
        onChange: (h) => l(h.target.value),
        onKeyDown: v
      }
    ),
    e.defaultValue !== void 0 && /* @__PURE__ */ s.jsxs("small", { className: "tfdEdit__hint", children: [
      "Standard: ",
      e.defaultValue || "(leer)"
    ] }),
    /\{\w+\}/.test(e.defaultValue ?? e.current) && /* @__PURE__ */ s.jsxs("small", { className: "tfdEdit__hint", children: [
      "Platzhalter in geschweiften Klammern (z. B. ",
      "{date}",
      ") werden automatisch ersetzt."
    ] }),
    !u && /* @__PURE__ */ s.jsx("small", { className: "tfdEdit__hint tfdEdit__hint--error", children: "Dieses Feld darf nicht leer sein." }),
    /* @__PURE__ */ s.jsxs("div", { className: "tfdEdit__dialogActions", children: [
      e.defaultValue !== void 0 && /* @__PURE__ */ s.jsx("button", { type: "button", onClick: () => t(null), children: "Standard" }),
      /* @__PURE__ */ s.jsx("span", {}),
      /* @__PURE__ */ s.jsx("button", { type: "button", onClick: n, children: "Abbrechen" }),
      /* @__PURE__ */ s.jsx("button", { type: "button", className: "tfdEdit__primary", onClick: d, disabled: !u, children: "Übernehmen" })
    ] })
  ] }) });
}
const Ou = [
  { command: "bold", label: "B", title: "Fett" },
  { command: "italic", label: "I", title: "Kursiv" },
  { command: "underline", label: "U", title: "Unterstrichen" },
  { command: "insertUnorderedList", label: "•", title: "Aufzählung" },
  { command: "insertOrderedList", label: "1.", title: "Nummerierte Liste" },
  { command: "removeFormat", label: "⌫", title: "Formatierung entfernen" }
];
function Dh({
  initial: e,
  onChange: t,
  onKeyDown: n
}) {
  const r = C.useRef(null), [l, i] = C.useState({});
  C.useEffect(() => {
    const u = r.current;
    if (!u) return;
    u.innerHTML = us(e), u.focus();
    const d = document.createRange();
    d.selectNodeContents(u), d.collapse(!1);
    const v = window.getSelection();
    v == null || v.removeAllRanges(), v == null || v.addRange(d);
  }, []);
  const o = () => {
    const u = r.current;
    if (!u) return;
    t(us(u.innerHTML));
    const d = {};
    for (const v of Ou)
      try {
        d[v.command] = document.queryCommandState(v.command);
      } catch {
        d[v.command] = !1;
      }
    i(d);
  }, a = (u) => {
    var d;
    (d = r.current) == null || d.focus(), document.execCommand(u, !1), o();
  };
  return /* @__PURE__ */ s.jsxs("div", { className: "tfdEdit__rich", children: [
    /* @__PURE__ */ s.jsx("div", { className: "tfdEdit__richToolbar", role: "toolbar", "aria-label": "Formatierung", children: Ou.map((u) => /* @__PURE__ */ s.jsx(
      "button",
      {
        type: "button",
        title: u.title,
        "aria-label": u.title,
        className: l[u.command] ? "active" : void 0,
        onMouseDown: (d) => {
          d.preventDefault(), a(u.command);
        },
        children: /* @__PURE__ */ s.jsx("span", { className: `tfdEdit__richIcon tfdEdit__richIcon--${u.command}`, children: u.label })
      },
      u.command
    )) }),
    /* @__PURE__ */ s.jsx(
      "div",
      {
        ref: r,
        className: "tfdEdit__richArea tfdRich",
        contentEditable: !0,
        suppressContentEditableWarning: !0,
        role: "textbox",
        "aria-multiline": "true",
        onInput: o,
        onKeyUp: o,
        onMouseUp: o,
        onBlur: o,
        onKeyDown: n,
        onPaste: (u) => {
          u.preventDefault(), document.execCommand("insertText", !1, u.clipboardData.getData("text/plain")), o();
        }
      }
    )
  ] });
}
function Fh({ clientFields: e, onClose: t }) {
  var l;
  const n = la(), r = {};
  for (const [i, o] of Object.entries(Gn))
    (r[l = o.group] ?? (r[l] = [])).push(i);
  return /* @__PURE__ */ s.jsxs("div", { className: "tfdEdit__panel", role: "dialog", "aria-label": "Alle Texte", children: [
    /* @__PURE__ */ s.jsxs("div", { className: "tfdEdit__panelHead", children: [
      /* @__PURE__ */ s.jsx("b", { children: "Alle Texte" }),
      /* @__PURE__ */ s.jsx("button", { type: "button", onClick: t, "aria-label": "Schließen", children: "×" })
    ] }),
    /* @__PURE__ */ s.jsxs("div", { className: "tfdEdit__panelBody", children: [
      /* @__PURE__ */ s.jsxs("section", { children: [
        /* @__PURE__ */ s.jsx("h4", { children: "Client" }),
        e.map((i) => {
          const o = n.pending[Xn({ target: "client", field: i.field })], a = o ? o.value ?? "" : i.value;
          return /* @__PURE__ */ s.jsxs(
            "button",
            {
              type: "button",
              className: o ? "tfdEdit__row tfdEdit__row--pending" : "tfdEdit__row",
              onClick: () => n.open({
                target: { target: "client", field: i.field },
                title: `Client: ${i.label}`,
                current: a,
                multiline: i.field !== "headline"
              }),
              children: [
                /* @__PURE__ */ s.jsx("small", { children: i.label }),
                /* @__PURE__ */ s.jsx("span", { children: a || "(leer)" })
              ]
            },
            i.field
          );
        })
      ] }),
      Object.entries(r).map(([i, o]) => /* @__PURE__ */ s.jsxs("section", { children: [
        /* @__PURE__ */ s.jsx("h4", { children: i }),
        o.map((a) => {
          const u = Gn[a], d = Xn({ target: "label", key: a }) in n.pending, v = n.raw(a);
          return /* @__PURE__ */ s.jsxs(
            "button",
            {
              type: "button",
              className: d ? "tfdEdit__row tfdEdit__row--pending" : "tfdEdit__row",
              onClick: () => n.open({
                target: { target: "label", key: a },
                title: `${u.group}: ${u.label}`,
                current: v,
                defaultValue: u.default,
                multiline: u.multiline,
                nullable: !0
              }),
              children: [
                /* @__PURE__ */ s.jsxs("small", { children: [
                  u.label,
                  v !== u.default ? " · angepasst" : ""
                ] }),
                /* @__PURE__ */ s.jsx("span", { children: v || "(leer)" })
              ]
            },
            a
          );
        })
      ] }, i))
    ] })
  ] });
}
const Ih = { ä: "ae", ö: "oe", ü: "ue", ß: "ss", Ä: "Ae", Ö: "Oe", Ü: "Ue" };
function nf(e) {
  return e.replace(/[äöüßÄÖÜ]/g, (t) => Ih[t] ?? t).normalize("NFKD").replace(/[̀-ͯ]/g, "").split(/[^A-Za-z0-9]+/).filter(Boolean);
}
function rf(e, t, n) {
  let r = e.slice(0, n);
  for (let l = 2; t.has(r); l += 1) {
    const i = `_${l}`;
    r = e.slice(0, n - i.length) + i;
  }
  return r;
}
function Mh(e, t) {
  let r = nf(e).slice(0, 5).map((l) => l.toLowerCase()).map((l, i) => i === 0 ? l : l.charAt(0).toUpperCase() + l.slice(1)).join("");
  return /^[a-z]/i.test(r) || (r = `frage${r}`), rf(r, t, 40);
}
function Du(e, t) {
  const n = nf(e).join("-").toLowerCase() || "option";
  return rf(n, t, 80);
}
const Rh = [
  { id: "single", label: "Auswahl – eine Antwort", questionType: "generic", fieldType: null, multiSelect: !1, withOptions: !0 },
  { id: "multi", label: "Auswahl – mehrere Antworten", questionType: "generic", fieldType: null, multiSelect: !0, withOptions: !0 }
], Bh = [
  { id: "text", label: "Textfeld (einzeilig)", questionType: "generic", fieldType: "text", multiSelect: !1, withOptions: !1 },
  { id: "textarea", label: "Textfeld (mehrzeilig)", questionType: "generic", fieldType: "textarea", multiSelect: !1, withOptions: !1 },
  { id: "email", label: "E-Mail", questionType: "generic", fieldType: "email", multiSelect: !1, withOptions: !1 },
  { id: "select", label: "Auswahlliste (Dropdown)", questionType: "generic", fieldType: "select", multiSelect: !1, withOptions: !0 },
  { id: "radio", label: "Auswahl – eine Antwort", questionType: "generic", fieldType: "radio", multiSelect: !1, withOptions: !0 },
  { id: "checkboxes", label: "Auswahl – mehrere Antworten", questionType: "generic", fieldType: "checkbox", multiSelect: !0, withOptions: !0 },
  { id: "consent", label: "Einzelne Checkbox (z. B. Zustimmung)", questionType: "generic", fieldType: "checkbox", multiSelect: !1, withOptions: !1 }
];
function $h({
  stepType: e,
  stepLabel: t,
  busy: n,
  onSubmit: r,
  onClose: l
}) {
  const i = e === "contact" ? Bh : Rh, [o, a] = C.useState(""), [u, d] = C.useState(""), [v, h] = C.useState(i[0].id), [g, x] = C.useState(!1), [j, N] = C.useState(""), H = C.useRef(null), p = i.find((E) => E.id === v) ?? i[0], c = j.split(`
`).map((E) => E.trim()).filter(Boolean), m = !n && o.trim() !== "" && (!p.withOptions || c.length > 0);
  C.useEffect(() => {
    var E;
    (E = H.current) == null || E.focus();
  }, []);
  const _ = () => {
    m && r({
      title: o.trim(),
      helpText: u.trim() || null,
      kind: p,
      required: g,
      optionTitles: p.withOptions ? c : []
    });
  };
  return /* @__PURE__ */ s.jsx("div", { className: "tfdEdit__backdrop", role: "presentation", onClick: n ? void 0 : l, children: /* @__PURE__ */ s.jsxs("div", { className: "tfdEdit__dialog", role: "dialog", "aria-modal": "true", "aria-label": "Frage hinzufügen", onClick: (E) => E.stopPropagation(), children: [
    /* @__PURE__ */ s.jsxs("span", { className: "tfdEdit__dialogTitle", children: [
      e === "contact" ? "Neues Kontaktfeld" : "Neue Frage",
      " · ",
      t
    ] }),
    /* @__PURE__ */ s.jsxs("label", { className: "tfdEdit__field", children: [
      /* @__PURE__ */ s.jsx("small", { children: e === "contact" ? "Bezeichnung" : "Frage" }),
      /* @__PURE__ */ s.jsx("input", { ref: H, type: "text", value: o, maxLength: 180, onChange: (E) => a(E.target.value) })
    ] }),
    e !== "contact" && /* @__PURE__ */ s.jsxs("label", { className: "tfdEdit__field", children: [
      /* @__PURE__ */ s.jsx("small", { children: "Hilfetext (optional)" }),
      /* @__PURE__ */ s.jsx("input", { type: "text", value: u, onChange: (E) => d(E.target.value) })
    ] }),
    /* @__PURE__ */ s.jsxs("label", { className: "tfdEdit__field", children: [
      /* @__PURE__ */ s.jsx("small", { children: "Art" }),
      /* @__PURE__ */ s.jsx("select", { value: v, onChange: (E) => h(E.target.value), children: i.map((E) => /* @__PURE__ */ s.jsx("option", { value: E.id, children: E.label }, E.id)) })
    ] }),
    p.withOptions && /* @__PURE__ */ s.jsxs("label", { className: "tfdEdit__field", children: [
      /* @__PURE__ */ s.jsx("small", { children: "Antworten – eine pro Zeile" }),
      /* @__PURE__ */ s.jsx("textarea", { rows: 5, value: j, onChange: (E) => N(E.target.value), placeholder: `Antwort 1
Antwort 2` })
    ] }),
    /* @__PURE__ */ s.jsxs("label", { className: "tfdEdit__check", children: [
      /* @__PURE__ */ s.jsx("input", { type: "checkbox", checked: g, onChange: (E) => x(E.target.checked) }),
      /* @__PURE__ */ s.jsx("span", { children: "Pflichtfeld" })
    ] }),
    /* @__PURE__ */ s.jsxs("div", { className: "tfdEdit__dialogActions", children: [
      /* @__PURE__ */ s.jsx("span", {}),
      /* @__PURE__ */ s.jsx("button", { type: "button", onClick: l, disabled: n, children: "Abbrechen" }),
      /* @__PURE__ */ s.jsx("button", { type: "button", className: "tfdEdit__primary", onClick: _, disabled: !m, children: n ? "Speichert…" : "Hinzufügen" })
    ] })
  ] }) });
}
function Uh({
  questionTitle: e,
  withText: t,
  busy: n,
  onSubmit: r,
  onClose: l
}) {
  const [i, o] = C.useState(""), [a, u] = C.useState(""), d = C.useRef(null), v = !n && i.trim() !== "";
  C.useEffect(() => {
    var g;
    (g = d.current) == null || g.focus();
  }, []);
  const h = () => {
    v && r({ title: i.trim(), text: a.trim() || null });
  };
  return /* @__PURE__ */ s.jsx("div", { className: "tfdEdit__backdrop", role: "presentation", onClick: n ? void 0 : l, children: /* @__PURE__ */ s.jsxs("div", { className: "tfdEdit__dialog", role: "dialog", "aria-modal": "true", "aria-label": "Antwort hinzufügen", onClick: (g) => g.stopPropagation(), children: [
    /* @__PURE__ */ s.jsxs("span", { className: "tfdEdit__dialogTitle", children: [
      "Neue Antwort · ",
      e
    ] }),
    /* @__PURE__ */ s.jsxs("label", { className: "tfdEdit__field", children: [
      /* @__PURE__ */ s.jsx("small", { children: "Titel" }),
      /* @__PURE__ */ s.jsx(
        "input",
        {
          ref: d,
          type: "text",
          value: i,
          maxLength: 140,
          onChange: (g) => o(g.target.value),
          onKeyDown: (g) => {
            g.key === "Enter" && (g.preventDefault(), h());
          }
        }
      )
    ] }),
    t && /* @__PURE__ */ s.jsxs("label", { className: "tfdEdit__field", children: [
      /* @__PURE__ */ s.jsx("small", { children: "Beschreibung (optional)" }),
      /* @__PURE__ */ s.jsx("textarea", { rows: 3, value: a, onChange: (g) => u(g.target.value) })
    ] }),
    /* @__PURE__ */ s.jsxs("div", { className: "tfdEdit__dialogActions", children: [
      /* @__PURE__ */ s.jsx("span", {}),
      /* @__PURE__ */ s.jsx("button", { type: "button", onClick: l, disabled: n, children: "Abbrechen" }),
      /* @__PURE__ */ s.jsx("button", { type: "button", className: "tfdEdit__primary", onClick: h, disabled: !v, children: n ? "Speichert…" : "Hinzufügen" })
    ] })
  ] }) });
}
function bl({ label: e, onDelete: t }) {
  const n = (r) => {
    r.preventDefault(), r.stopPropagation(), t();
  };
  return /* @__PURE__ */ s.jsx(
    "span",
    {
      className: "tfdEdit__delete",
      role: "button",
      tabIndex: 0,
      title: e,
      "aria-label": e,
      onClick: n,
      onKeyDown: (r) => {
        (r.key === "Enter" || r.key === " ") && n(r);
      },
      children: "×"
    }
  );
}
const gr = {
  clientId: "no1",
  headline: "Chiptuning Händler werden",
  intro: "Finde heraus, welches Partner-Modell und welche Tool-Richtung zu dir passt.",
  privacyNotice: "Mit dem Absenden erklärst du dich einverstanden, dass deine Angaben zur Bearbeitung deiner Anfrage gespeichert werden.",
  ctaLabel: "Anfrage senden"
}, Kh = [
  {
    value: "start",
    title: "Neu starten",
    text: "Ich möchte in das Thema Chiptuning einsteigen."
  },
  {
    value: "workshop",
    title: "Werkstatt erweitern",
    text: "Ich habe Kundenkontakt und möchte Chiptuning anbieten."
  },
  {
    value: "active",
    title: "Aktiver Tuner",
    text: "Ich möchte regelmäßig Fahrzeuge bearbeiten."
  },
  {
    value: "network",
    title: "Händlernetz / Master",
    text: "Ich denke an Master, Slaves oder White-Label."
  }
], Vh = [
  {
    value: "none",
    title: "Keine Erfahrung",
    text: "Ich brauche einen geführten Einstieg."
  },
  {
    value: "diagnosis",
    title: "Diagnose / Codierung",
    text: "Ich arbeite schon am Fahrzeug."
  },
  {
    value: "workshop",
    title: "Werkstatt-Erfahrung",
    text: "Ich habe regelmäßig Kundenfahrzeuge."
  },
  {
    value: "tuning",
    title: "Chiptuning-Erfahrung",
    text: "Ich lese/schreibe bereits Steuergeräte."
  }
], Hh = [
  { value: "pkw", title: "PKW", text: "Standard-Fahrzeuge, Performance und Daily Driver." },
  { value: "lkw", title: "LKW", text: "Nutzfahrzeuge, Flotten und Speditionen." },
  { value: "motorrad", title: "Motorrad", text: "Bike-Tuning und Performance-Anwendungen." },
  { value: "agrar", title: "Agrar", text: "Traktoren, Landmaschinen und Eco-Anwendungen." },
  { value: "atv", title: "Quad", text: "ATV, Quad und Side-by-Side." },
  { value: "boat", title: "Boot", text: "Boote und Marine-Anwendungen." },
  { value: "jetski", title: "Jetski", text: "JetSki und Wassersport-Fahrzeuge." }
], lf = [
  {
    value: "none",
    title: "Noch kein Tool",
    text: "Ich brauche zuerst eine Tool-Beratung."
  },
  {
    value: "autotuner",
    title: "Autotuner",
    text: "Autotuner Master oder Slave vorhanden."
  },
  {
    value: "kess3",
    title: "Alientech KESS3",
    text: "KESS3 Master oder Slave vorhanden."
  },
  {
    value: "flex",
    title: "Magic Motorsport FLEX",
    text: "FLEX Tool vorhanden."
  },
  {
    value: "cmd",
    title: "CMD Flash",
    text: "CMD Tool vorhanden."
  },
  {
    value: "dimsport",
    title: "Dimsport",
    text: "New Genius / Trasdata oder Dimsport vorhanden."
  },
  {
    value: "autoflasher",
    title: "AutoFlasher",
    text: "AutoFlasher Tool vorhanden."
  },
  {
    value: "other",
    title: "Anderes Tool",
    text: "Ich nutze ein anderes Lese-/Schreibtool."
  }
], Qh = [
  { value: "stage1", title: "Stage 1", text: "Leistungsoptimierung für Kundenfahrzeuge." },
  { value: "stage2", title: "Stage 2", text: "Optimierung mit Hardware-Anpassungen." },
  { value: "eco", title: "Eco-Tuning", text: "Verbrauchsoptimierung für Flotten und Gewerbe." },
  { value: "fileService", title: "File Service", text: "Files lesen, prüfen lassen und schreiben." },
  { value: "diagnostic", title: "Diagnose Support", text: "Technische Rückfragen, Fehlerbilder und Fälle." },
  { value: "special", title: "Sonderoptionen", text: "VMax, DSG, Start-Stop und weitere Optionen." }
], of = [
  {
    value: "full_package",
    title: "Website + Konfigurator",
    text: "Komplette Website mit Website-Modul und Chiptuning-Konfigurator."
  },
  {
    value: "website_only",
    title: "Nur Website",
    text: "Die Händler-Website ohne Konfigurator."
  },
  {
    value: "configurator_only",
    title: "Nur Chiptuning-Konfigurator",
    text: "Das Widget für die Fahrzeug- und Leistungsanfrage."
  },
  {
    value: "none",
    title: "Nicht benötigt",
    text: "Ich brauche dafür aktuell keine Website-Empfehlung."
  }
], bh = [
  { value: "low", title: "1–5 Fahrzeuge / Monat", text: "Kleiner Start oder gelegentliche Anfragen." },
  { value: "medium", title: "6–20 Fahrzeuge / Monat", text: "Regelmäßiges Geschäft mit Wachstum." },
  { value: "high", title: "20+ Fahrzeuge / Monat", text: "Professioneller Betrieb mit Volumen." },
  { value: "network", title: "Händler / Netzwerk", text: "Mehrere Standorte, Slaves oder Partner." }
];
function Gh(e, t) {
  if (e.tool === "none")
    return {
      status: "tool_required",
      packageName: "Tool Starter",
      leadStatus: "tool_consulting",
      cta: "Tool-Beratung anfragen",
      summary: "Für den Händlerstart wird zuerst ein passendes Lese-/Schreibtool benötigt. Danach kann die Partner-Aktivierung vorbereitet werden.",
      bullets: [
        "Tool-Beratung nach Fahrzeugbereich",
        "Prüfung der passenden Protokolle",
        "Startplan für den Händlerzugang"
      ]
    };
  if (e.website && e.website !== "none") {
    const r = {
      full_package: {
        packageName: "Händler-Website Komplettpaket",
        summary: "Für deinen Start als Chiptuning-Händler empfehlen wir dir eine komplette Website mit integriertem Chiptuning-Konfigurator. Damit können Kunden direkt Fahrzeuge auswählen, Leistungsdaten ansehen und Anfragen senden.",
        bullets: [
          "Website + Konfigurator im Paket",
          "Schneller Start mit kompletter Händlerpräsenz",
          "Direkte technische Abstimmung für die Einbindung"
        ],
        cta: "Website-Paket anfragen"
      },
      website_only: {
        packageName: "Händler-Website",
        summary: "Du brauchst zuerst einen professionellen Online-Auftritt. Die Website kann später jederzeit um den Chiptuning-Konfigurator erweitert werden.",
        bullets: [
          "Professionelle Händler-Website",
          "Struktur für Kontakt und Leistungspakete",
          "Geeignet für den reinen Webauftritt"
        ],
        cta: "Website anfragen"
      },
      configurator_only: {
        packageName: "Chiptuning-Konfigurator Widget",
        summary: "Du hast bereits eine Website. Der Konfigurator kann als Widget oder API-Anbindung integriert werden und erweitert deine Seite um Fahrzeugauswahl, Leistungsdaten und Anfragefunktion.",
        bullets: [
          "Konfigurator-Widget für deine Website",
          "Einbindung in bestehende Seiten",
          "Fokus auf Fahrzeug- und Leistungsanfragen"
        ],
        cta: "Konfigurator anfragen"
      }
    }[e.website];
    if (r)
      return {
        status: "ready",
        packageKey: e.website,
        packageName: r.packageName,
        leadStatus: "new_partner_lead",
        cta: r.cta,
        summary: r.summary,
        bullets: r.bullets
      };
  }
  return e.goal === "network" || e.volume === "network" ? {
    status: "ready",
    packageName: "Master / Netzwerk Partner",
    leadStatus: "new_partner_lead",
    cta: "Partnerstart anfragen",
    summary: "Du passt in Richtung Master, Händlernetz oder White-Label-Struktur mit eigenem Tool und skalierbaren Abläufen.",
    bullets: [
      "Partnerzugang mit Netzwerk-Fokus",
      "Skalierbare File-Service-Prozesse",
      "Technische Abstimmung für Slaves und Abläufe"
    ]
  } : e.volume === "high" || e.experience === "tuning" ? {
    status: "ready",
    packageName: "Profi Partner",
    leadStatus: "new_partner_lead",
    cta: "Partnerstart anfragen",
    summary: "Du hast bereits die richtige Basis für regelmäßige Fahrzeuge und einen professionellen Partner-Workflow.",
    bullets: [
      "Händlerkonditionen",
      "Schnelle Bearbeitung",
      "Technischer Support"
    ]
  } : {
    status: "ready",
    packageName: "Werkstatt / Slave Partner",
    leadStatus: "new_partner_lead",
    cta: "Partnerstart anfragen",
    summary: "Du kannst mit eigenem Tool und klarer Fahrzeugausrichtung als Werkstatt- oder Slave-Partner starten.",
    bullets: [
      "Eigener Händlerzugang",
      "File-Service für Kundenfahrzeuge",
      "Geführter Einstieg in den Ablauf"
    ]
  };
}
const Xh = { low: 3, medium: 12, high: 25, network: 40 }, Yh = [
  {
    key: "entry",
    label: "Einstieg",
    type: "questions",
    questions: [
      { answerKey: "goal", title: "Was ist dein Ziel?", questionType: "generic", multiSelect: !1, options: Kh },
      { answerKey: "experience", title: "Wie viel Erfahrung hast du?", questionType: "generic", multiSelect: !1, options: Vh }
    ]
  },
  {
    key: "vehicleTool",
    label: "Fahrzeug & Tool",
    type: "questions",
    questions: [
      { answerKey: "vehicles", title: "Welche Fahrzeuge möchtest du bearbeiten?", questionType: "vehicleType", multiSelect: !0, options: Hh },
      {
        answerKey: "tool",
        title: "Hast du bereits ein eigenes Tool?",
        questionType: "toolManufacturer",
        multiSelect: !1,
        helpText: "Ohne eigenes Tuning-Tool ist keine direkte Händler-Aktivierung möglich. Dann geht es zuerst in die Tool-Beratung.",
        options: lf
      }
    ]
  },
  {
    key: "offerVolume",
    label: "Angebot & Volumen",
    type: "questions",
    questions: [
      { answerKey: "services", title: "Welche Leistungen willst du anbieten?", questionType: "service", multiSelect: !0, options: Qh },
      { answerKey: "website", title: "Welche Website möchtest du anbieten?", questionType: "generic", multiSelect: !1, options: of },
      {
        answerKey: "volume",
        title: "Wie viele Fahrzeuge erwartest du?",
        questionType: "volume",
        multiSelect: !1,
        options: bh.map((e) => ({ ...e, numericValue: Xh[e.value] }))
      }
    ]
  },
  { key: "recommendation", label: "Empfehlung", type: "recommendation", questions: [] },
  {
    key: "contact",
    label: "Kontakt",
    type: "contact",
    questions: [
      { answerKey: "name", title: "Name", questionType: "generic", multiSelect: !1, fieldType: "text", required: !0, options: [] },
      { answerKey: "company", title: "Firma", questionType: "generic", multiSelect: !1, fieldType: "text", required: !1, options: [] },
      { answerKey: "email", title: "E-Mail", questionType: "generic", multiSelect: !1, fieldType: "email", required: !0, options: [] },
      { answerKey: "phone", title: "Telefon", questionType: "generic", multiSelect: !1, fieldType: "text", required: !1, options: [] },
      { answerKey: "message", title: "Nachricht", questionType: "generic", multiSelect: !1, fieldType: "textarea", required: !1, options: [] },
      {
        answerKey: "privacyAccepted",
        title: "Mit dem Absenden erklärst du dich einverstanden, dass deine Angaben zur Bearbeitung der Anfrage gespeichert werden und wir dich kontaktieren.",
        questionType: "generic",
        multiSelect: !1,
        fieldType: "checkbox",
        required: !0,
        options: []
      }
    ]
  }
];
function Zh(e) {
  return {
    value: e.value,
    title: e.title,
    text: e.text ?? "",
    icon: e.icon,
    imageUrl: e.imageUrl,
    id: e.id,
    optionId: e.optionId,
    numericValue: e.numericValue
  };
}
function Ar(e, t) {
  return e.optionId ? { target: "option", id: e.optionId, field: t } : null;
}
function Ll(e, t) {
  return e.id ? { target: "question", id: e.id, field: t } : null;
}
function pt(e, t, n) {
  return t ? { target: e, id: t, field: n } : null;
}
function Fu(e) {
  const t = {};
  for (const n of e ?? []) {
    if (!n || typeof n != "object") continue;
    const r = n;
    typeof r.key == "string" && typeof r.id == "number" && (t[r.key] = r.id);
  }
  return t;
}
function Gl(e, t) {
  return e[t];
}
function ho(e, t, n) {
  return { ...e, [t]: n };
}
function wr(e, t) {
  var n;
  return t === "privacyAccepted" ? e.privacyAccepted : (n = e.contact) == null ? void 0 : n[t];
}
function Wl(e, t) {
  const n = e.dependsOnAnswerKey, r = e.dependsOnValue;
  if (!n || !r) return !0;
  const l = Gl(t, n) ?? wr(t, n);
  return Array.isArray(l) ? l.includes(r) : String(l ?? "") === r;
}
function go(e, t) {
  const n = e ?? [];
  return n.includes(t) ? n.filter((r) => r !== t) : [...n, t];
}
function Jh(e) {
  var t;
  return !!((t = e.vehicles) != null && t.length && e.tool);
}
function Ae(e) {
  if (!e) return;
  const t = Number(e);
  if (Number.isFinite(t))
    return `${t.toLocaleString("de-DE", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} €*`;
}
function nn(e) {
  const t = Number(e == null ? void 0 : e.specialPrice);
  return Number.isFinite(t) && t > 0;
}
function At(e) {
  return nn(e) ? e == null ? void 0 : e.specialPrice : e == null ? void 0 : e.price;
}
function qh(e, t) {
  if (!e) return 0;
  const n = t.find((r) => r.value === e);
  return (n == null ? void 0 : n.numericValue) ?? 0;
}
function eg(e) {
  return !e || e === "none" || e === "other" ? "unknown" : "slave";
}
function Iu(e, t, n, r, l) {
  const i = t.contact ?? {}, o = t.vehicles ?? [], a = o.map((x) => n[x]).filter((x) => typeof x == "number"), u = t.services ?? [], d = t.website ?? "", v = t.tool ?? "", h = qh(t.volume, r), g = eg(t.tool);
  return {
    clientId: e,
    contact: i,
    answers: t,
    recommendation: l,
    source: "no1_partner_wizard",
    selectedTools: t.selectedTools ?? [],
    // New Symfony recommendation service fields (VehicleType IDs, not slugs).
    currentTool: v,
    vehicleCategories: a,
    mainVehicleCategory: a[0] ?? "",
    services: u,
    website: d,
    goal: t.goal ?? "",
    experience: t.experience ?? "",
    monthlyVehicleCount: h,
    desiredToolLevel: g,
    // Lead / compatibility fields.
    packageName: l == null ? void 0 : l.packageName,
    packageKey: l == null ? void 0 : l.packageKey,
    leadStatus: l == null ? void 0 : l.leadStatus,
    status: l == null ? void 0 : l.status,
    name: i.name,
    company: i.company,
    email: i.email,
    phone: i.phone,
    message: i.message,
    privacyAccepted: t.privacyAccepted === !0,
    vehicles: o,
    tool: v,
    volume: t.volume,
    payload: {
      clientId: e,
      contact: i,
      answers: t,
      recommendation: l,
      currentTool: v,
      vehicleCategories: a,
      mainVehicleCategory: a[0] ?? "",
      services: u,
      website: d,
      monthlyVehicleCount: h,
      desiredToolLevel: g,
      privacyAccepted: t.privacyAccepted === !0,
      source: "no1_partner_wizard"
    }
  };
}
function Mu(e, t) {
  try {
    const n = new Date(e), r = new Intl.DateTimeFormat("de-DE", { weekday: "short", day: "2-digit", month: "2-digit", year: "numeric", timeZone: t }).format(n), l = new Intl.DateTimeFormat("de-DE", { hour: "2-digit", minute: "2-digit", timeZone: t }).format(n);
    return `${r.replace(",", "")} · ${l}`;
  } catch {
    return e;
  }
}
function tg(e, t) {
  try {
    const n = new Date(e);
    return {
      weekday: new Intl.DateTimeFormat("de-DE", { weekday: "short", timeZone: t }).format(n).replace(".", ""),
      date: new Intl.DateTimeFormat("de-DE", { day: "2-digit", month: "2-digit", timeZone: t }).format(n)
    };
  } catch {
    return { weekday: "", date: e.slice(0, 10) };
  }
}
function Ol() {
  return /* @__PURE__ */ s.jsxs("svg", { viewBox: "0 0 20 20", fill: "none", xmlns: "http://www.w3.org/2000/svg", "aria-hidden": "true", children: [
    /* @__PURE__ */ s.jsx("circle", { cx: "10", cy: "10", r: "9", fill: "currentColor", opacity: "0.15" }),
    /* @__PURE__ */ s.jsx("path", { d: "M6 10.5L8.5 13L14 7", stroke: "currentColor", strokeWidth: "2", strokeLinecap: "round", strokeLinejoin: "round" })
  ] });
}
function ng() {
  return /* @__PURE__ */ s.jsxs("svg", { viewBox: "0 0 20 20", fill: "none", xmlns: "http://www.w3.org/2000/svg", "aria-hidden": "true", children: [
    /* @__PURE__ */ s.jsx("circle", { cx: "10", cy: "10", r: "9", fill: "currentColor", opacity: "0.15" }),
    /* @__PURE__ */ s.jsx("path", { d: "M7 7L13 13M13 7L7 13", stroke: "currentColor", strokeWidth: "2", strokeLinecap: "round", strokeLinejoin: "round" })
  ] });
}
function rg({
  option: e,
  selected: t,
  onClick: n,
  onDelete: r
}) {
  const l = e.imageUrl ?? e.icon;
  return /* @__PURE__ */ s.jsxs(
    "button",
    {
      type: "button",
      className: [
        "tfdWizard__option",
        l ? "tfdWizard__option--withIcon" : "",
        t ? "selected" : ""
      ].filter(Boolean).join(" "),
      onClick: n,
      "data-testid": `option-${e.value}`,
      children: [
        l && /* @__PURE__ */ s.jsx("img", { className: "tfdWizard__optionIcon", src: l, alt: "", loading: "lazy", "aria-hidden": "true" }),
        /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__optionBody", children: [
          /* @__PURE__ */ s.jsx("strong", { children: /* @__PURE__ */ s.jsx(ae, { target: Ar(e, "title"), value: e.title, title: "Antwortoption: Titel" }) }),
          /* @__PURE__ */ s.jsx("span", { className: "tfdWizard__optionText", children: /* @__PURE__ */ s.jsx(ae, { target: Ar(e, "text"), value: e.text, title: "Antwortoption: Beschreibung", multiline: !0, nullable: !0, rich: !0 }) })
        ] }),
        r && /* @__PURE__ */ s.jsx(bl, { label: "Antwort löschen", onDelete: r })
      ]
    }
  );
}
function lg({
  clientId: e = "no1",
  apiBaseUrl: t = "",
  primaryColor: n = "#E31E24",
  theme: r = "light",
  editMode: l = !1,
  editCsrf: i = ""
}) {
  var ka, wa, _a;
  const o = !!(l && i), [a, u] = C.useState(gr), [d, v] = C.useState(""), [h, g] = C.useState(0), [x, j] = C.useState({}), [N, H] = C.useState(!1), [p, c] = C.useState(""), [m, _] = C.useState(null), [E, A] = C.useState(""), [W, F] = C.useState(!1), [U, $] = C.useState(null), [ve, jt] = C.useState([]), [Zt, qn] = C.useState(!1), [Fi, gn] = C.useState(""), [er, z] = C.useState(0), [M, B] = C.useState(""), [b, ne] = C.useState(""), [Jt, dt] = C.useState(""), [tr, it] = C.useState(0), [Ke, ll] = C.useState({}), [qt, il] = C.useState(null), [sf, oa] = C.useState(!1), [ol, sa] = C.useState(!1), [aa, Et] = C.useState(""), [Ve, vn] = C.useState(null), [yn, ua] = C.useState(!1), ca = C.useRef(!1), sl = C.useMemo(() => {
    const f = { ...Lu, ...a.labels ?? {} };
    for (const y of Object.values(Ke))
      if (y.target.target === "label") {
        const k = y.target.key;
        f[k] = y.value ?? Lu[k] ?? "";
      }
    return f;
  }, [a.labels, Ke]), Tt = C.useCallback(
    (f, y) => qd(sl[f] ?? f, y),
    [sl]
  ), da = C.useCallback((f) => {
    il(f), Et("");
  }, []), af = C.useMemo(() => ({
    enabled: o,
    t: Tt,
    raw: (f) => sl[f] ?? "",
    pending: Ke,
    open: da
  }), [o, Tt, sl, Ke, da]), xn = Object.keys(Ke).length;
  C.useEffect(() => {
    let f = !0;
    return po(t, e).then((y) => {
      f && (u({ ...gr, ...y }), v(""));
    }).catch((y) => {
      if (!f) return;
      u(gr);
      const k = typeof y == "object" && y !== null && "status" in y ? String(y.status ?? "offline") : "offline";
      v(`Config konnte nicht geladen werden (${k}). Lokale Fallback-Konfiguration aktiv.`);
    }), () => {
      f = !1;
    };
  }, [t, e]);
  const Ii = C.useMemo(
    () => Gh(x),
    [x, a]
  ), ft = C.useMemo(
    () => a.steps && a.steps.length > 0 ? a.steps : Yh,
    [a]
  ), Nt = C.useMemo(() => {
    const f = {};
    for (const y of ft)
      for (const k of y.questions) {
        const L = k.options.map(Zh);
        if (k.answerKey === "tool") {
          const D = L.some((R) => R.value === "none");
          f[k.answerKey] = D ? L : [lf[0], ...L];
        } else if (k.answerKey === "website") {
          const D = L.some((R) => R.value === "none");
          f[k.answerKey] = D ? L : [of[0], ...L];
        } else
          f[k.answerKey] = L;
      }
    return f;
  }, [ft]), kn = Nt.vehicles ?? [], uf = Nt.services ?? [], cf = Nt.website ?? [], df = Nt.tool ?? [], fa = Nt.volume ?? [], Mi = C.useMemo(
    () => Object.fromEntries(
      kn.filter((f) => typeof f.id == "number").map((f) => [f.value, f.id])
    ),
    [kn]
  );
  C.useEffect(() => {
    if (!Jh(x)) {
      _(null), A("");
      return;
    }
    let f = !0;
    F(!0), A("");
    const y = Iu(e, x, Mi, fa, Ii);
    return _h(t, y).then((k) => {
      f && (_(k), A(""));
    }).catch((k) => {
      if (!f) return;
      _(null);
      const L = k instanceof Error ? k.message : "Recommendation API nicht erreichbar.";
      A(`${L} Lokale Empfehlung aktiv.`);
    }).finally(() => {
      f && F(!1);
    }), () => {
      f = !1;
    };
  }, [x, t, e, Ii, Mi, tr]);
  const we = ft[h], re = m ?? Ii, pa = C.useMemo(
    () => (re.recommendedTools ?? []).map((f) => f.key),
    [re]
  ), ff = Math.round((h + 1) / ft.length * 100);
  C.useEffect(() => {
    if (!U) return;
    const f = (y) => {
      y.key === "Escape" && $(null);
    };
    return window.addEventListener("keydown", f), () => window.removeEventListener("keydown", f);
  }, [U]), C.useEffect(() => {
    j((f) => {
      const y = f.selectedTools ?? [];
      if (y.length === 0) return f;
      const k = y.filter((L) => pa.includes(L));
      return k.length === y.length ? f : { ...f, selectedTools: k };
    });
  }, [pa]);
  const wn = !!((ka = a.appointment) != null && ka.enabled), al = ((wa = a.appointment) == null ? void 0 : wa.timezone) || "Europe/Berlin";
  C.useEffect(() => {
    if (!wn || we.type !== "contact") return;
    let f = !0;
    return qn(!0), gn(""), wh(t, e).then((y) => {
      f && (jt(y), B((k) => {
        var L;
        return y.some((D) => D.date === k) ? k : ((L = y[0]) == null ? void 0 : L.date) ?? "";
      }), ne((k) => y.some((L) => L.slots.some((D) => D.start === k)) ? k : ""));
    }).catch(() => {
      f && (jt([]), gn("load"));
    }).finally(() => {
      f && qn(!1);
    }), () => {
      f = !1;
    };
  }, [wn, we.type, t, e, er]);
  const pf = C.useMemo(() => Fu(a.packages), [a.packages]), ul = C.useMemo(() => Fu(a.tools), [a.tools]), nr = m != null && m.packageKey ? pf[m.packageKey] : void 0;
  C.useEffect(() => {
    var f;
    !o || ca.current || !((f = a.steps) != null && f.length) || (ca.current = !0, j((y) => {
      if (Object.keys(y).length > 0) return y;
      let k = {};
      for (const L of ft)
        if (L.type === "questions")
          for (const D of L.questions) {
            const R = Nt[D.answerKey] ?? [];
            R.length !== 0 && (k = ho(
              k,
              D.answerKey,
              D.multiSelect ? R.slice(0, 2).map((G) => G.value) : R[0].value
            ));
          }
      return k;
    }));
  }, [o, a.steps, ft, Nt]), C.useEffect(() => {
    if (!o || xn === 0) return;
    const f = (y) => {
      y.preventDefault(), y.returnValue = "";
    };
    return window.addEventListener("beforeunload", f), () => window.removeEventListener("beforeunload", f);
  }, [o, xn]);
  const mf = (f) => {
    if (!qt) return;
    const y = Xn(qt.target);
    if (f !== null && f === qt.current && !(y in Ke)) {
      il(null);
      return;
    }
    ll((k) => ({ ...k, [y]: { target: qt.target, value: f } })), il(null);
  }, hf = async () => {
    if (!(!o || xn === 0 || ol)) {
      sa(!0), Et("");
      try {
        const f = Object.values(Ke).map((k) => ({ ...k.target, value: k.value }));
        await hh(t, e, i, f);
        const y = await po(t, e);
        u({ ...gr, ...y }), ll({}), it((k) => k + 1), Et(`${f.length} ${f.length === 1 ? "Änderung" : "Änderungen"} gespeichert.`);
      } catch (f) {
        Et(f instanceof Error ? f.message : "Speichern fehlgeschlagen.");
      } finally {
        sa(!1);
      }
    }
  }, cl = async (f, y) => {
    if (!o || yn) return !1;
    ua(!0), Et("");
    try {
      await f();
      const k = await po(t, e);
      return u({ ...gr, ...k }), it((L) => L + 1), Et(y), !0;
    } catch (k) {
      return Et(k instanceof Error ? k.message : "Speichern fehlgeschlagen."), !1;
    } finally {
      ua(!1);
    }
  }, ma = (f) => {
    ll((y) => Object.fromEntries(
      Object.entries(y).filter(([k]) => !f.some((L) => k.startsWith(L)))
    ));
  }, gf = (f) => {
    if (!f.id) return;
    const y = f.options.filter((D) => D.optionId).length, k = `„${f.title}“ wirklich löschen?${y ? ` Die ${y} Antworten werden mit gelöscht.` : ""}

Bereits eingegangene Anfragen bleiben unverändert.`;
    if (!window.confirm(k)) return;
    const L = f.id;
    cl(() => vh(t, e, i, L), `„${f.title}“ gelöscht.`).then((D) => {
      D && (ma([`question:${L}:`, ...f.options.filter((R) => R.optionId).map((R) => `option:${R.optionId}:`)]), j((R) => {
        const G = { ...R };
        return delete G[f.answerKey], G;
      }));
    });
  }, dl = (f) => {
    if (!f.optionId || !window.confirm(`Antwort „${f.title}“ wirklich löschen?`)) return;
    const y = f.optionId;
    cl(() => xh(t, e, i, y), `Antwort „${f.title}“ gelöscht.`).then((k) => {
      k && ma([`option:${y}:`]);
    });
  }, vf = (f, y) => {
    if (!f.id) return;
    const k = new Set(ft.flatMap((R) => R.questions.map((G) => G.answerKey))), L = /* @__PURE__ */ new Set(), D = f.id;
    cl(() => gh(t, e, i, {
      stepId: D,
      answerKey: Mh(y.title, k),
      title: y.title,
      helpText: y.helpText,
      questionType: y.kind.questionType,
      fieldType: y.kind.fieldType,
      multiSelect: y.kind.multiSelect,
      required: y.required,
      options: y.optionTitles.map((R) => {
        const G = Du(R, L);
        return L.add(G), { value: G, title: R };
      })
    }), `„${y.title}“ hinzugefügt.`).then((R) => {
      R && vn(null);
    });
  }, yf = (f, y) => {
    if (!f.id) return;
    const k = f.id, L = Du(y.title, new Set(f.options.map((D) => D.value)));
    cl(
      () => yh(t, e, i, k, { value: L, title: y.title, ...y.text ? { text: y.text } : {} }),
      `Antwort „${y.title}“ hinzugefügt.`
    ).then((D) => {
      D && vn(null);
    });
  }, ha = (f) => f.questionType === "generic" || f.questionType === "volume", ga = (f, y, k) => !o || !f.id ? null : /* @__PURE__ */ s.jsxs("div", { className: "tfdEdit__structureBar", children: [
    f.dependsOnAnswerKey && /* @__PURE__ */ s.jsxs("small", { children: [
      "nur sichtbar bei „",
      f.dependsOnAnswerKey,
      "“",
      f.dependsOnValue ? ` = ${f.dependsOnValue}` : ""
    ] }),
    k && /* @__PURE__ */ s.jsx("button", { type: "button", onClick: () => vn({ kind: "option", question: f }), disabled: yn, children: "+ Antwort" }),
    f.questionType === "service" && /* @__PURE__ */ s.jsx("small", { children: "Antworten = aktive Leistungen des Clients (EasyAdmin → Partner Wizard → Leistungen / Einstellungen)" }),
    /* @__PURE__ */ s.jsxs("button", { type: "button", className: "tfdEdit__danger", onClick: () => gf(f), disabled: yn, children: [
      y,
      " löschen"
    ] })
  ] }), va = (f) => !o || !f.id ? null : /* @__PURE__ */ s.jsxs("button", { type: "button", className: "tfdEdit__addQuestion", onClick: () => vn({ kind: "question", step: f }), disabled: yn, children: [
    "+ ",
    f.type === "contact" ? "Feld hinzufügen" : "Frage hinzufügen"
  ] }), xf = [
    { field: "headline", label: "Headline", value: a.headline },
    { field: "introText", label: "Intro-Text", value: a.intro },
    { field: "toolDisclaimer", label: "Tool-Disclaimer", value: a.toolDisclaimer ?? "" },
    { field: "privacyNotice", label: "DSGVO-Hinweis (Client)", value: a.privacyNotice }
  ], fl = C.useMemo(() => {
    var f;
    return o || we.type === "recommendation" ? !0 : we.type === "contact" ? wn && ((f = a.appointment) != null && f.required) && !b ? !1 : we.questions.filter((y) => Wl(y, x) && y.required).every((y) => {
      const k = wr(x, y.answerKey);
      return y.fieldType === "checkbox" ? y.multiSelect ? Array.isArray(k) && k.length > 0 : k === !0 : !!(k && String(k).trim());
    }) : we.questions.filter((y) => Wl(y, x)).every((y) => {
      const k = Gl(x, y.answerKey);
      return y.multiSelect ? Array.isArray(k) && k.length > 0 : !!k;
    });
  }, [o, x, we, wn, (_a = a.appointment) == null ? void 0 : _a.required, b]), kf = (f, y) => {
    j((k) => ho(k, f, y)), c("");
  }, wf = (f, y) => {
    j((k) => ho(k, f, go(Gl(k, f), y))), c("");
  }, ya = kn.length > 0 && kn.every((f) => (x.vehicles ?? []).includes(f.value)), _f = () => {
    j((f) => ({
      ...f,
      vehicles: ya ? [] : kn.map((y) => y.value)
    })), c("");
  }, Sf = (f, y, k = !1) => /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__grid", children: f.map((L) => {
    const D = Gl(x, y), R = Array.isArray(D) ? D.includes(L.value) : D === L.value;
    return /* @__PURE__ */ s.jsx(
      rg,
      {
        option: L,
        selected: R,
        onDelete: o && L.optionId ? () => dl(L) : void 0,
        onClick: () => {
          k ? wf(y, L.value) : kf(y, L.value);
        }
      },
      L.value
    );
  }) }), jf = () => {
    fl && (g((f) => Math.min(f + 1, ft.length - 1)), c(""));
  }, Ef = () => {
    g((f) => Math.max(f - 1, 0)), c("");
  }, pl = (f, y) => {
    j((k) => ({
      ...k,
      contact: {
        ...k.contact,
        [f]: y
      }
    })), c("");
  }, Tf = (f, y) => {
    j(f === "privacyAccepted" ? (k) => ({ ...k, privacyAccepted: y }) : (k) => ({
      ...k,
      contact: {
        ...k.contact,
        [f]: y ? "true" : ""
      }
    })), c("");
  }, Nf = (f, y) => {
    j((k) => {
      var R;
      const L = (R = k.contact) == null ? void 0 : R[f], D = Array.isArray(L) ? L : [];
      return {
        ...k,
        contact: {
          ...k.contact,
          [f]: go(D, y)
        }
      };
    }), c("");
  }, xa = (f) => {
    j((y) => ({
      ...y,
      selectedTools: go(y.selectedTools, f)
    })), c("");
  }, ml = (f) => {
    $(f);
  }, zf = () => {
    if (!U) return null;
    const f = U.product, y = Ae(At(f)), k = nn(f) ? Ae(f == null ? void 0 : f.price) : void 0, L = U.imageUrl ?? (f == null ? void 0 : f.imageUrl), D = (x.selectedTools ?? []).includes(U.key);
    return /* @__PURE__ */ s.jsx(
      "div",
      {
        className: "tfdWizard__modalBackdrop",
        role: "presentation",
        onClick: () => $(null),
        children: /* @__PURE__ */ s.jsxs(
          "div",
          {
            className: "tfdWizard__productModal",
            role: "dialog",
            "aria-modal": "true",
            "aria-label": (f == null ? void 0 : f.title) ?? U.name,
            onClick: (R) => R.stopPropagation(),
            children: [
              /* @__PURE__ */ s.jsx(
                "button",
                {
                  type: "button",
                  className: "tfdWizard__modalClose",
                  onClick: () => $(null),
                  "aria-label": "Produktansicht schließen",
                  children: "×"
                }
              ),
              /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__productModalMedia", children: L ? /* @__PURE__ */ s.jsx("img", { src: L, alt: (f == null ? void 0 : f.title) ?? U.name }) : /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__productModalPlaceholder", children: "No1" }) }),
              /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__productModalBody", children: [
                /* @__PURE__ */ s.jsx("span", { children: /* @__PURE__ */ s.jsx(O, { k: "modal.eyebrow" }) }),
                /* @__PURE__ */ s.jsx("h3", { children: (f == null ? void 0 : f.title) ?? U.name }),
                y && /* @__PURE__ */ s.jsxs("p", { children: [
                  k && /* @__PURE__ */ s.jsx("s", { className: "tfdWizard__priceOriginal", children: k }),
                  /* @__PURE__ */ s.jsx("strong", { children: y })
                ] }),
                U.description && /* @__PURE__ */ s.jsx("p", { children: U.description }),
                /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__productFacts", children: [
                  (f == null ? void 0 : f.sku) && /* @__PURE__ */ s.jsxs("div", { children: [
                    /* @__PURE__ */ s.jsx("em", { children: /* @__PURE__ */ s.jsx(O, { k: "modal.sku" }) }),
                    /* @__PURE__ */ s.jsx("b", { children: f.sku })
                  ] }),
                  U.level && /* @__PURE__ */ s.jsxs("div", { children: [
                    /* @__PURE__ */ s.jsx("em", { children: /* @__PURE__ */ s.jsx(O, { k: "modal.level" }) }),
                    /* @__PURE__ */ s.jsx("b", { children: U.level })
                  ] }),
                  /* @__PURE__ */ s.jsxs("div", { children: [
                    /* @__PURE__ */ s.jsx("em", { children: /* @__PURE__ */ s.jsx(O, { k: "modal.match" }) }),
                    /* @__PURE__ */ s.jsx("b", { children: /* @__PURE__ */ s.jsx(O, { k: U.fromCombination ? "modal.exact" : "modal.fit" }) })
                  ] })
                ] }),
                /* @__PURE__ */ s.jsx(
                  "button",
                  {
                    type: "button",
                    className: "tfdWizard__modalSelect",
                    onClick: () => xa(U.key),
                    "aria-pressed": D,
                    children: /* @__PURE__ */ s.jsx(O, { k: D ? "modal.remove" : "modal.add" })
                  }
                )
              ] })
            ]
          }
        )
      }
    );
  }, Cf = async () => {
    var y;
    if (!fl || N) return;
    if (o) {
      c("Bearbeitungsmodus: Es wird keine Anfrage gesendet.");
      return;
    }
    H(!0), c("");
    const f = {
      ...Iu(e, x, Mi, fa, re),
      ...wn && b ? { appointment: { start: b } } : {}
    };
    try {
      const k = await Sh(t, f), L = (y = k == null ? void 0 : k.appointment) == null ? void 0 : y.start;
      if (L) {
        const D = Mu(L, al);
        dt(D), ne(""), z((R) => R + 1), c(Tt("send.successAppointment", { date: D }));
      } else
        c(Tt("send.success"));
    } catch (k) {
      if ((typeof k == "object" && k !== null && "status" in k ? k.status : void 0) === 409)
        ne(""), z((D) => D + 1), c(Tt("send.slotTaken"));
      else {
        const D = k instanceof Error ? k.message : "Unbekannter API-Fehler";
        c(Tt("send.error", { message: D }));
      }
    } finally {
      H(!1);
    }
  }, Pf = () => {
    var zt, Ct;
    const f = (x.vehicles ?? []).map((T) => kn.find((le) => le.value === T)).filter((T) => !!T).slice(0, 4), y = (x.services ?? []).map((T) => uf.find((le) => le.value === T)).filter((T) => !!T).slice(0, 4), k = cf.find((T) => T.value === x.website), L = (zt = df.find((T) => T.value === x.tool)) == null ? void 0 : zt.title, D = (re.recommendedTools ?? []).filter((T) => (x.selectedTools ?? []).includes(T.key)), R = D.reduce((T, le) => {
      const Pe = Number(At(le.product));
      return Number.isFinite(Pe) ? T + Pe : T;
    }, 0), G = !!((Ct = x.vehicles) != null && Ct.length && x.tool), w = !!(x.tool && x.tool !== "none"), ee = D.length > 0, Y = we.type === "recommendation" && ["full_package", "website_only", "configurator_only"].includes(re.packageKey ?? "");
    return /* @__PURE__ */ s.jsxs("aside", { className: "tfdWizard__promoAside", "aria-label": "Tool Empfehlungen", children: [
      (f.length > 0 || y.length > 0 || k || L) && /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__promoCard tfdWizard__summaryCard", children: [
        /* @__PURE__ */ s.jsx("span", { children: /* @__PURE__ */ s.jsx(O, { k: "summary.title" }) }),
        L && /* @__PURE__ */ s.jsxs("p", { className: "tfdWizard__summaryLine", children: [
          /* @__PURE__ */ s.jsx("b", { children: /* @__PURE__ */ s.jsx(O, { k: "summary.tool" }) }),
          /* @__PURE__ */ s.jsx("span", { className: `tfdWizard__statusIcon ${w ? "tfdWizard__statusIcon--yes" : "tfdWizard__statusIcon--no"}`, children: w ? /* @__PURE__ */ s.jsx(Ol, {}) : /* @__PURE__ */ s.jsx(ng, {}) }),
          L
        ] }),
        f.length > 0 && /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__summaryLine", children: [
          /* @__PURE__ */ s.jsx("b", { children: /* @__PURE__ */ s.jsx(O, { k: "summary.vehicles" }) }),
          /* @__PURE__ */ s.jsx("span", { className: "tfdWizard__summaryIconList", children: f.map((T) => {
            const le = T.imageUrl ?? T.icon;
            return /* @__PURE__ */ s.jsxs("span", { className: "tfdWizard__summaryIconItem", title: T.title, children: [
              le ? /* @__PURE__ */ s.jsx("img", { src: le, alt: "", loading: "lazy" }) : /* @__PURE__ */ s.jsx("span", { className: "tfdWizard__statusIcon tfdWizard__statusIcon--yes", children: /* @__PURE__ */ s.jsx(Ol, {}) }),
              T.title
            ] }, T.value);
          }) })
        ] }),
        y.length > 0 && /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__summaryLine", children: [
          /* @__PURE__ */ s.jsx("b", { children: /* @__PURE__ */ s.jsx(O, { k: "summary.services" }) }),
          /* @__PURE__ */ s.jsx("span", { className: "tfdWizard__summaryIconList", children: y.map((T) => {
            const le = T.imageUrl ?? T.icon;
            return /* @__PURE__ */ s.jsxs("span", { className: "tfdWizard__summaryIconItem", title: T.title, children: [
              le ? /* @__PURE__ */ s.jsx("img", { src: le, alt: "", loading: "lazy" }) : /* @__PURE__ */ s.jsx("span", { className: "tfdWizard__statusIcon tfdWizard__statusIcon--yes", children: /* @__PURE__ */ s.jsx(Ol, {}) }),
              T.title
            ] }, T.value);
          }) })
        ] }),
        k && /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__summaryLine", children: [
          /* @__PURE__ */ s.jsx("b", { children: /* @__PURE__ */ s.jsx(O, { k: "summary.website" }) }),
          /* @__PURE__ */ s.jsx("span", { className: "tfdWizard__summaryIconList", children: /* @__PURE__ */ s.jsxs("span", { className: "tfdWizard__summaryIconItem", title: k.title, children: [
            /* @__PURE__ */ s.jsx("span", { className: "tfdWizard__statusIcon tfdWizard__statusIcon--yes", children: /* @__PURE__ */ s.jsx(Ol, {}) }),
            k.title
          ] }) })
        ] })
      ] }),
      we.type === "recommendation" && Y && /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__promoCard tfdWizard__promoCard--accent", children: [
        /* @__PURE__ */ s.jsx("span", { children: /* @__PURE__ */ s.jsx(O, { k: "promo.websiteTitle" }) }),
        /* @__PURE__ */ s.jsx("strong", { children: /* @__PURE__ */ s.jsx(ae, { target: pt("package", nr, "title"), value: re.packageName, title: "Paket: Titel" }) }),
        /* @__PURE__ */ s.jsx("p", { children: /* @__PURE__ */ s.jsx(ae, { target: pt("package", nr, "description"), value: re.packageText ?? re.summary, title: "Paket: Beschreibung", multiline: !0 }) })
      ] }),
      we.type === "recommendation" && /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__promoCard tfdWizard__selectedProductsCard", children: [
        /* @__PURE__ */ s.jsx("span", { children: /* @__PURE__ */ s.jsx(O, { k: "selected.title" }) }),
        ee ? /* @__PURE__ */ s.jsxs(s.Fragment, { children: [
          /* @__PURE__ */ s.jsxs("strong", { children: [
            D.length,
            " ",
            /* @__PURE__ */ s.jsx(O, { k: D.length === 1 ? "selected.positionSingular" : "selected.positionPlural" })
          ] }),
          /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__selectedProductsList", children: D.map((T) => {
            var V, rr, lr, ir, or;
            const le = Ae(At(T.product)), Pe = nn(T.product) ? Ae((V = T.product) == null ? void 0 : V.price) : void 0;
            return /* @__PURE__ */ s.jsxs("article", { children: [
              (T.imageUrl || ((rr = T.product) == null ? void 0 : rr.imageUrl)) && /* @__PURE__ */ s.jsx("img", { src: T.imageUrl ?? ((lr = T.product) == null ? void 0 : lr.imageUrl), alt: ((ir = T.product) == null ? void 0 : ir.title) ?? T.name, loading: "lazy" }),
              /* @__PURE__ */ s.jsxs("div", { children: [
                /* @__PURE__ */ s.jsx("b", { children: ((or = T.product) == null ? void 0 : or.title) ?? T.name }),
                Pe && /* @__PURE__ */ s.jsx("s", { className: "tfdWizard__priceOriginal", children: Pe }),
                le && /* @__PURE__ */ s.jsx("em", { children: le }),
                /* @__PURE__ */ s.jsx("button", { type: "button", onClick: () => ml(T), children: /* @__PURE__ */ s.jsx(O, { k: "product.details" }) })
              ] })
            ] }, T.key);
          }) }),
          R > 0 && /* @__PURE__ */ s.jsxs("p", { className: "tfdWizard__selectedProductsTotal", children: [
            /* @__PURE__ */ s.jsx("b", { children: /* @__PURE__ */ s.jsx(O, { k: "selected.total" }) }),
            " ",
            Ae(String(R))
          ] }),
          /* @__PURE__ */ s.jsx("p", { className: "tfdWizard__priceDisclaimer", children: /* @__PURE__ */ s.jsx(O, { k: "price.disclaimer" }) })
        ] }) : /* @__PURE__ */ s.jsx("p", { children: /* @__PURE__ */ s.jsx(O, { k: "selected.empty" }) })
      ] }),
      !w && h < 3 && /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__promoCard tfdWizard__promoCard--accent", children: [
        /* @__PURE__ */ s.jsx("span", { children: /* @__PURE__ */ s.jsx(O, { k: "toolAd.eyebrow" }) }),
        /* @__PURE__ */ s.jsx("strong", { children: /* @__PURE__ */ s.jsx(O, { k: "toolAd.title" }) }),
        /* @__PURE__ */ s.jsx("p", { children: /* @__PURE__ */ s.jsx(O, { k: "toolAd.text" }) }),
        G && E && /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__miniNotice", children: E }),
        G ? W ? /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__miniNotice", children: /* @__PURE__ */ s.jsx(O, { k: "toolAd.loading" }) }) : re.recommendedTools && re.recommendedTools.length > 0 ? /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__adList", children: re.recommendedTools.slice(0, 4).map((T) => {
          var V;
          const le = Ae(At(T.product)), Pe = nn(T.product) ? Ae((V = T.product) == null ? void 0 : V.price) : void 0;
          return /* @__PURE__ */ s.jsxs("article", { className: T.imageUrl ? "tfdWizard__adItem--withImage" : void 0, children: [
            T.imageUrl && /* @__PURE__ */ s.jsx("img", { className: "tfdWizard__adImage", src: T.imageUrl, alt: T.name, loading: "lazy" }),
            /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__adBody", children: [
              /* @__PURE__ */ s.jsx("b", { children: /* @__PURE__ */ s.jsx(ae, { target: pt("tool", ul[T.key], "name"), value: T.name, title: "Tool: Name" }) }),
              T.fromCombination && /* @__PURE__ */ s.jsx("span", { className: "tfdWizard__adBadge", children: /* @__PURE__ */ s.jsx(O, { k: "toolAd.matchBadge" }) }),
              T.description && /* @__PURE__ */ s.jsx("small", { children: /* @__PURE__ */ s.jsx(ae, { target: pt("tool", ul[T.key], "description"), value: T.description, title: "Tool: Beschreibung", multiline: !0, nullable: !0 }) }),
              T.product && /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__adProduct", children: [
                Pe && /* @__PURE__ */ s.jsx("s", { className: "tfdWizard__priceOriginal", children: Pe }),
                le && /* @__PURE__ */ s.jsx("span", { className: "tfdWizard__adPrice", children: le }),
                /* @__PURE__ */ s.jsx(
                  "button",
                  {
                    type: "button",
                    className: "tfdWizard__adLink",
                    onClick: () => ml(T),
                    children: /* @__PURE__ */ s.jsx(O, { k: "product.view" })
                  }
                )
              ] })
            ] })
          ] }, T.key);
        }) }) : G ? /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__miniNotice", children: /* @__PURE__ */ s.jsx(O, { k: "toolAd.empty" }) }) : /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__tagList", children: [
          /* @__PURE__ */ s.jsx("em", { children: "Autotuner" }),
          /* @__PURE__ */ s.jsx("em", { children: "KESS3" }),
          /* @__PURE__ */ s.jsx("em", { children: "FLEX" })
        ] }) : /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__miniNotice", children: /* @__PURE__ */ s.jsx(O, { k: "toolAd.needAnswers" }) }),
        re.recommendedTools && re.recommendedTools.length > 0 && /* @__PURE__ */ s.jsx("p", { className: "tfdWizard__priceDisclaimer", children: /* @__PURE__ */ s.jsx(O, { k: "price.disclaimer" }) })
      ] }),
      a.toolDisclaimer && we.key === "vehicleTool" && /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__miniNotice", children: /* @__PURE__ */ s.jsx(ae, { target: { target: "client", field: "toolDisclaimer" }, value: a.toolDisclaimer, title: "Client: Tool-Disclaimer", multiline: !0 }) }),
      we.type === "contact" && /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__promoCard tfdWizard__selectedProductsCard", children: [
        /* @__PURE__ */ s.jsx("span", { children: /* @__PURE__ */ s.jsx(O, { k: "selected.title" }) }),
        ee ? /* @__PURE__ */ s.jsxs(s.Fragment, { children: [
          /* @__PURE__ */ s.jsxs("strong", { children: [
            D.length,
            " ",
            /* @__PURE__ */ s.jsx(O, { k: D.length === 1 ? "selected.positionSingular" : "selected.positionPlural" })
          ] }),
          /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__selectedProductsList", children: D.map((T) => {
            var V, rr, lr, ir, or;
            const le = Ae(At(T.product)), Pe = nn(T.product) ? Ae((V = T.product) == null ? void 0 : V.price) : void 0;
            return /* @__PURE__ */ s.jsxs("article", { children: [
              (T.imageUrl || ((rr = T.product) == null ? void 0 : rr.imageUrl)) && /* @__PURE__ */ s.jsx("img", { src: T.imageUrl ?? ((lr = T.product) == null ? void 0 : lr.imageUrl), alt: ((ir = T.product) == null ? void 0 : ir.title) ?? T.name, loading: "lazy" }),
              /* @__PURE__ */ s.jsxs("div", { children: [
                /* @__PURE__ */ s.jsx("b", { children: ((or = T.product) == null ? void 0 : or.title) ?? T.name }),
                Pe && /* @__PURE__ */ s.jsx("s", { className: "tfdWizard__priceOriginal", children: Pe }),
                le && /* @__PURE__ */ s.jsx("em", { children: le }),
                /* @__PURE__ */ s.jsx("button", { type: "button", onClick: () => ml(T), children: /* @__PURE__ */ s.jsx(O, { k: "product.details" }) })
              ] })
            ] }, T.key);
          }) }),
          R > 0 && /* @__PURE__ */ s.jsxs("p", { className: "tfdWizard__selectedProductsTotal", children: [
            /* @__PURE__ */ s.jsx("b", { children: /* @__PURE__ */ s.jsx(O, { k: "selected.total" }) }),
            " ",
            Ae(String(R))
          ] }),
          /* @__PURE__ */ s.jsx("p", { className: "tfdWizard__priceDisclaimer", children: /* @__PURE__ */ s.jsx(O, { k: "price.disclaimer" }) })
        ] }) : /* @__PURE__ */ s.jsx("p", { children: /* @__PURE__ */ s.jsx(O, { k: "selected.emptyContact" }) })
      ] })
    ] });
  }, Af = (f) => /* @__PURE__ */ s.jsxs(s.Fragment, { children: [
    f.questions.filter((y) => o || Wl(y, x)).map((y) => /* @__PURE__ */ s.jsxs("section", { className: "tfdWizard__block", children: [
      /* @__PURE__ */ s.jsx("h3", { className: "tfdWizard__title", children: /* @__PURE__ */ s.jsx(ae, { target: Ll(y, "title"), value: y.title, title: "Frage: Titel" }) }),
      ga(y, "Frage", ha(y)),
      y.questionType === "vehicleType" && /* @__PURE__ */ s.jsx(
        "button",
        {
          type: "button",
          className: "tfdWizard__selectAllButton",
          onClick: _f,
          "data-testid": "vehicles-select-all-button",
          children: /* @__PURE__ */ s.jsx(O, { k: ya ? "vehicles.deselectAll" : "vehicles.selectAll" })
        }
      ),
      (y.helpText || o && y.id) && /* @__PURE__ */ s.jsx("p", { className: "tfdWizard__lead", children: /* @__PURE__ */ s.jsx(ae, { target: Ll(y, "helpText"), value: y.helpText, title: "Frage: Hilfetext", multiline: !0, nullable: !0 }) }),
      Sf(Nt[y.answerKey] ?? [], y.answerKey, y.multiSelect)
    ] }, y.answerKey)),
    va(f)
  ] }), Lf = () => {
    var L, D, R;
    const f = ve.find((G) => G.date === M) ?? ve[0], y = ((L = a.appointment) == null ? void 0 : L.title) || "Beratungstermin", k = ((D = a.appointment) == null ? void 0 : D.durationMinutes) ?? 30;
    return /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__appointment", "data-testid": "appointment-picker", children: [
      /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__appointmentHead", children: [
        /* @__PURE__ */ s.jsxs("span", { className: "tfdWizard__checkboxGroupLabel", children: [
          /* @__PURE__ */ s.jsx(O, { k: "appointment.choose", vars: { title: y } }),
          (R = a.appointment) != null && R.required ? " *" : /* @__PURE__ */ s.jsxs(s.Fragment, { children: [
            " ",
            /* @__PURE__ */ s.jsx(O, { k: "appointment.optional" })
          ] })
        ] }),
        /* @__PURE__ */ s.jsx("small", { children: /* @__PURE__ */ s.jsx(O, { k: "appointment.meta", vars: { duration: k, timezone: al.replace("_", " ") } }) })
      ] }),
      Jt && /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__appointmentBooked", children: /* @__PURE__ */ s.jsx(O, { k: "appointment.booked", vars: { date: Jt } }) }),
      Zt && ve.length === 0 ? /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__appointmentEmpty", children: /* @__PURE__ */ s.jsx(O, { k: "appointment.loading" }) }) : Fi ? /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__appointmentEmpty", children: /* @__PURE__ */ s.jsx(O, { k: "appointment.loadError" }) }) : ve.length === 0 ? /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__appointmentEmpty", children: /* @__PURE__ */ s.jsx(O, { k: "appointment.empty" }) }) : /* @__PURE__ */ s.jsxs(s.Fragment, { children: [
        /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__appointmentDays", role: "tablist", children: ve.map((G) => {
          const w = tg(G.slots[0].start, al);
          return /* @__PURE__ */ s.jsxs(
            "button",
            {
              type: "button",
              role: "tab",
              "aria-selected": G.date === (f == null ? void 0 : f.date),
              className: G.date === (f == null ? void 0 : f.date) ? "active" : "",
              onClick: () => B(G.date),
              children: [
                /* @__PURE__ */ s.jsx("small", { children: w.weekday }),
                /* @__PURE__ */ s.jsx("b", { children: w.date })
              ]
            },
            G.date
          );
        }) }),
        f && /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__appointmentSlots", children: f.slots.map((G) => {
          const w = G.start === b;
          return /* @__PURE__ */ s.jsx(
            "button",
            {
              type: "button",
              className: w ? "active" : "",
              "aria-pressed": w,
              onClick: () => {
                ne(w ? "" : G.start), c("");
              },
              children: G.time
            },
            G.start
          );
        }) }),
        b && /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__appointmentSelected", children: /* @__PURE__ */ s.jsx("b", { children: /* @__PURE__ */ s.jsx(O, { k: "appointment.selected", vars: { date: Mu(b, al) } }) }) })
      ] })
    ] });
  }, Wf = (f) => {
    const y = (w) => w.fieldType === "checkbox" && !w.multiSelect, k = f.questions.filter((w) => o || Wl(w, x)), L = (w) => ["select", "radio"].includes(w.fieldType ?? "") || w.fieldType === "checkbox" && w.multiSelect, D = (w) => {
      if (!o || !w.id) return null;
      const ee = L(w) && ha(w);
      return /* @__PURE__ */ s.jsxs(s.Fragment, { children: [
        ee && w.fieldType === "select" && /* @__PURE__ */ s.jsxs("div", { className: "tfdEdit__chips", children: [
          /* @__PURE__ */ s.jsx("small", { children: "Antworten:" }),
          w.options.map((Y) => /* @__PURE__ */ s.jsxs("span", { className: "tfdEdit__chip", children: [
            /* @__PURE__ */ s.jsx(ae, { target: Ar(Y, "title"), value: Y.title, title: "Antwortoption: Titel" }),
            Y.optionId && /* @__PURE__ */ s.jsx(bl, { label: "Antwort löschen", onDelete: () => dl(Y) })
          ] }, Y.value))
        ] }),
        ga(w, "Feld", ee)
      ] });
    }, R = k.filter((w) => !y(w)), G = k.filter(y);
    return /* @__PURE__ */ s.jsxs("section", { className: "tfdWizard__block", children: [
      /* @__PURE__ */ s.jsx("h3", { className: "tfdWizard__title", children: /* @__PURE__ */ s.jsx(O, { k: "contact.title" }) }),
      /* @__PURE__ */ s.jsx("p", { className: "tfdWizard__lead", children: /* @__PURE__ */ s.jsx(O, { k: "contact.lead" }) }),
      /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__form", children: R.map((w) => {
        const ee = wr(x, w.answerKey), Y = typeof ee == "string" ? ee : "", zt = Array.isArray(ee) ? ee : [], Ct = /* @__PURE__ */ s.jsxs(s.Fragment, { children: [
          /* @__PURE__ */ s.jsx(ae, { target: Ll(w, "title"), value: w.title, title: "Kontaktfeld: Bezeichnung" }),
          w.required ? " *" : ""
        ] }), T = `contact-${w.answerKey}-input`, le = w.fieldType === "radio" || w.fieldType === "checkbox", Pe = w.fieldType === "textarea" || le;
        return le ? /* @__PURE__ */ s.jsxs("div", { className: Pe ? "tfdWizard__fieldFull" : void 0, children: [
          /* @__PURE__ */ s.jsx("span", { className: "tfdWizard__checkboxGroupLabel", children: Ct }),
          w.fieldType === "radio" ? /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__radioGroup", "data-testid": T, children: w.options.map((V) => /* @__PURE__ */ s.jsxs("label", { className: "tfdWizard__radioOption", children: [
            /* @__PURE__ */ s.jsx(
              "input",
              {
                type: "radio",
                name: w.answerKey,
                checked: Y === V.value,
                onChange: () => pl(w.answerKey, V.value)
              }
            ),
            /* @__PURE__ */ s.jsx("span", { children: /* @__PURE__ */ s.jsx(ae, { target: Ar(V, "title"), value: V.title, title: "Antwortoption: Titel" }) }),
            o && V.optionId && /* @__PURE__ */ s.jsx(bl, { label: "Antwort löschen", onDelete: () => dl(V) })
          ] }, V.value)) }) : /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__checkboxGroup", "data-testid": T, children: w.options.map((V) => /* @__PURE__ */ s.jsxs("label", { className: "tfdWizard__checkboxOption", children: [
            /* @__PURE__ */ s.jsx(
              "input",
              {
                type: "checkbox",
                checked: zt.includes(V.value),
                onChange: () => Nf(w.answerKey, V.value)
              }
            ),
            /* @__PURE__ */ s.jsx("span", { children: /* @__PURE__ */ s.jsx(ae, { target: Ar(V, "title"), value: V.title, title: "Antwortoption: Titel" }) }),
            o && V.optionId && /* @__PURE__ */ s.jsx(bl, { label: "Antwort löschen", onDelete: () => dl(V) })
          ] }, V.value)) }),
          D(w)
        ] }, w.answerKey) : /* @__PURE__ */ s.jsxs("label", { className: Pe ? "tfdWizard__fieldFull" : void 0, children: [
          /* @__PURE__ */ s.jsx("span", { children: Ct }),
          w.fieldType === "textarea" ? /* @__PURE__ */ s.jsx(
            "textarea",
            {
              value: Y,
              onChange: (V) => pl(w.answerKey, V.target.value),
              "data-testid": T
            }
          ) : w.fieldType === "select" ? /* @__PURE__ */ s.jsxs(
            "select",
            {
              value: Y,
              onChange: (V) => pl(w.answerKey, V.target.value),
              "data-testid": T,
              children: [
                /* @__PURE__ */ s.jsx("option", { value: "", children: Tt("contact.selectPlaceholder") }),
                w.options.map((V) => /* @__PURE__ */ s.jsx("option", { value: V.value, children: V.title }, V.value))
              ]
            }
          ) : /* @__PURE__ */ s.jsx(
            "input",
            {
              type: w.fieldType === "email" ? "email" : "text",
              value: Y,
              onChange: (V) => pl(w.answerKey, V.target.value),
              "data-testid": T
            }
          ),
          D(w)
        ] }, w.answerKey);
      }) }),
      wn && Lf(),
      G.map((w) => {
        const ee = wr(x, w.answerKey) === !0 || wr(x, w.answerKey) === "true";
        return /* @__PURE__ */ s.jsxs("label", { className: "tfdWizard__privacy", children: [
          /* @__PURE__ */ s.jsx(
            "input",
            {
              type: "checkbox",
              checked: ee,
              onChange: (Y) => Tf(w.answerKey, Y.target.checked),
              "data-testid": `contact-${w.answerKey}-checkbox`
            }
          ),
          /* @__PURE__ */ s.jsxs("span", { children: [
            /* @__PURE__ */ s.jsx(ae, { target: Ll(w, "title"), value: w.title, title: "Checkbox: Text", multiline: !0 }),
            D(w)
          ] })
        ] }, w.answerKey);
      }),
      va(f),
      p && /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__notice", children: p })
    ] });
  }, Of = () => {
    var f, y;
    switch (we.type) {
      case "questions":
        return Af(we);
      case "recommendation": {
        const k = Tt("recommendation.extraApi"), L = Array.from(new Set([...re.bullets ?? [], k].filter(Boolean))), D = ((f = re.recommendedTools) == null ? void 0 : f.slice(0, 4)) ?? [], R = x.selectedTools ?? [];
        return D.filter((w) => R.includes(w.key)).reduce((w, ee) => {
          const Y = Number(At(ee.product));
          return Number.isFinite(Y) ? w + Y : w;
        }, 0), /* @__PURE__ */ s.jsxs("section", { className: "tfdWizard__block tfdWizard__recommendationStep", children: [
          /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__recommendationHero", children: [
            /* @__PURE__ */ s.jsx("span", { children: /* @__PURE__ */ s.jsx(O, { k: "recommendation.eyebrow" }) }),
            /* @__PURE__ */ s.jsx("h3", { children: /* @__PURE__ */ s.jsx(ae, { target: pt("package", nr, "title"), value: re.packageName, title: "Paket: Titel" }) }),
            /* @__PURE__ */ s.jsx("p", { children: /* @__PURE__ */ s.jsx(ae, { target: pt("package", nr, "description"), value: re.summary, title: "Paket: Beschreibung", multiline: !0 }) })
          ] }),
          /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__recommendationPanel", children: [
            /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__recommendationPanelHeader", children: [
              /* @__PURE__ */ s.jsx("span", { children: /* @__PURE__ */ s.jsx(O, { k: "recommendation.toolsTitle" }) }),
              W && /* @__PURE__ */ s.jsx("em", { children: /* @__PURE__ */ s.jsx(O, { k: "recommendation.loading" }) })
            ] }),
            D.length > 0 ? /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__toolShowcase", children: D.map((w) => {
              var Ct;
              const ee = Ae(At(w.product)), Y = nn(w.product) ? Ae((Ct = w.product) == null ? void 0 : Ct.price) : void 0, zt = R.includes(w.key);
              return /* @__PURE__ */ s.jsxs(
                "article",
                {
                  className: [
                    "tfdWizard__toolShowcaseItem",
                    w.imageUrl ? "tfdWizard__toolShowcaseItem--withImage" : "",
                    zt ? "tfdWizard__toolShowcaseItem--selected" : ""
                  ].filter(Boolean).join(" "),
                  children: [
                    w.imageUrl && /* @__PURE__ */ s.jsx("img", { className: "tfdWizard__toolShowcaseImage", src: w.imageUrl, alt: w.name, loading: "lazy" }),
                    /* @__PURE__ */ s.jsxs("div", { children: [
                      /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__toolShowcaseTop", children: [
                        /* @__PURE__ */ s.jsx("b", { children: /* @__PURE__ */ s.jsx(ae, { target: pt("tool", ul[w.key], "name"), value: w.name, title: "Tool: Name" }) }),
                        /* @__PURE__ */ s.jsx(
                          "button",
                          {
                            type: "button",
                            className: "tfdWizard__cartToggle",
                            onClick: () => xa(w.key),
                            "aria-pressed": zt,
                            children: /* @__PURE__ */ s.jsx(O, { k: zt ? "recommendation.selected" : "recommendation.select" })
                          }
                        )
                      ] }),
                      w.fromCombination && /* @__PURE__ */ s.jsx("small", { children: /* @__PURE__ */ s.jsx(O, { k: "recommendation.exactMatch" }) }),
                      w.description && /* @__PURE__ */ s.jsx("p", { children: /* @__PURE__ */ s.jsx(ae, { target: pt("tool", ul[w.key], "description"), value: w.description, title: "Tool: Beschreibung", multiline: !0, nullable: !0 }) }),
                      /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__toolShowcaseMeta", children: [
                        w.level && /* @__PURE__ */ s.jsx("span", { children: w.level }),
                        Y && /* @__PURE__ */ s.jsx("s", { className: "tfdWizard__priceOriginal", children: Y }),
                        ee && /* @__PURE__ */ s.jsx("strong", { children: ee }),
                        w.product && /* @__PURE__ */ s.jsx("button", { type: "button", onClick: () => ml(w), children: /* @__PURE__ */ s.jsx(O, { k: "product.view" }) })
                      ] })
                    ] })
                  ]
                },
                w.key
              );
            }) }) : /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__miniNotice", children: /* @__PURE__ */ s.jsx(O, { k: "recommendation.noTools" }) })
          ] }),
          re.recommendedProducts && re.recommendedProducts.length > 0 && /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__recommendationPanel", children: [
            /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__recommendationPanelHeader", children: /* @__PURE__ */ s.jsx("span", { children: /* @__PURE__ */ s.jsx(O, { k: "recommendation.productsTitle" }) }) }),
            /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__toolShowcase", children: re.recommendedProducts.map((w) => {
              const ee = Ae(At(w)), Y = nn(w) ? Ae(w.price) : void 0;
              return /* @__PURE__ */ s.jsxs(
                "article",
                {
                  className: [
                    "tfdWizard__toolShowcaseItem",
                    w.imageUrl ? "tfdWizard__toolShowcaseItem--withImage" : ""
                  ].filter(Boolean).join(" "),
                  children: [
                    w.imageUrl && /* @__PURE__ */ s.jsx("img", { className: "tfdWizard__toolShowcaseImage", src: w.imageUrl, alt: w.title, loading: "lazy" }),
                    /* @__PURE__ */ s.jsxs("div", { children: [
                      /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__toolShowcaseTop", children: /* @__PURE__ */ s.jsx("b", { children: w.title }) }),
                      /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__toolShowcaseMeta", children: [
                        w.sku && /* @__PURE__ */ s.jsx("span", { children: w.sku }),
                        Y && /* @__PURE__ */ s.jsx("s", { className: "tfdWizard__priceOriginal", children: Y }),
                        ee && /* @__PURE__ */ s.jsx("strong", { children: ee })
                      ] })
                    ] })
                  ]
                },
                w.uid ?? w.title
              );
            }) })
          ] }),
          (D.length > 0 || (((y = re.recommendedProducts) == null ? void 0 : y.length) ?? 0) > 0) && /* @__PURE__ */ s.jsx("p", { className: "tfdWizard__priceDisclaimer", children: /* @__PURE__ */ s.jsx(O, { k: "price.disclaimer" }) }),
          /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__extrasPanel", children: [
            /* @__PURE__ */ s.jsx("span", { children: /* @__PURE__ */ s.jsx(O, { k: "recommendation.extrasTitle" }) }),
            /* @__PURE__ */ s.jsx("ul", { children: L.map((w) => {
              var Y;
              const ee = (Y = re.bulletIcons) == null ? void 0 : Y[w];
              return /* @__PURE__ */ s.jsxs("li", { className: ee ? "tfdWizard__extra--icon" : void 0, children: [
                ee && /* @__PURE__ */ s.jsx("img", { src: ee, alt: "", className: "tfdWizard__extraIcon" }),
                w === k ? /* @__PURE__ */ s.jsx(O, { k: "recommendation.extraApi" }) : w
              ] }, w);
            }) })
          ] })
        ] });
      }
      case "contact":
        return Wf(we);
      default:
        return null;
    }
  };
  return /* @__PURE__ */ s.jsx(Ch, { value: af, children: /* @__PURE__ */ s.jsxs(
    "div",
    {
      className: `tfdWizard tfdWizard--${r}${o ? " tfdWizard--editing" : ""}`,
      style: { "--partner-wizard-primary": n },
      "data-testid": "partner-wizard",
      children: [
        o && /* @__PURE__ */ s.jsxs("div", { className: "tfdEdit__toolbar", children: [
          /* @__PURE__ */ s.jsxs("div", { className: "tfdEdit__toolbarInfo", children: [
            /* @__PURE__ */ s.jsx("b", { children: "Bearbeitungsmodus" }),
            /* @__PURE__ */ s.jsx("span", { children: "Markierte Texte anklicken · Fragen/Antworten hinzufügen und löschen (sofort gespeichert) · alle Schritte frei wählbar · es wird nichts gesendet" })
          ] }),
          /* @__PURE__ */ s.jsxs("div", { className: "tfdEdit__toolbarActions", children: [
            /* @__PURE__ */ s.jsx("button", { type: "button", onClick: () => oa((f) => !f), children: "Alle Texte" }),
            /* @__PURE__ */ s.jsx("button", { type: "button", onClick: () => {
              ll({}), Et("");
            }, disabled: xn === 0 || ol, children: "Verwerfen" }),
            /* @__PURE__ */ s.jsx("button", { type: "button", className: "tfdEdit__primary", onClick: hf, disabled: xn === 0 || ol, children: ol ? "Speichert…" : `Speichern (${xn})` })
          ] }),
          aa && /* @__PURE__ */ s.jsx("div", { className: "tfdEdit__notice", children: aa })
        ] }),
        /* @__PURE__ */ s.jsxs("header", { className: "tfdWizard__header", children: [
          /* @__PURE__ */ s.jsx("span", { children: /* @__PURE__ */ s.jsx(O, { k: "header.eyebrow" }) }),
          /* @__PURE__ */ s.jsx("h2", { children: /* @__PURE__ */ s.jsx(ae, { target: { target: "client", field: "headline" }, value: a.headline, title: "Client: Headline" }) }),
          /* @__PURE__ */ s.jsx("p", { children: /* @__PURE__ */ s.jsx(ae, { target: { target: "client", field: "introText" }, value: a.intro, title: "Client: Intro-Text", multiline: !0 }) })
        ] }),
        d && /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__error", children: d }),
        /* @__PURE__ */ s.jsx("div", { className: "tfdWizard__progress", children: /* @__PURE__ */ s.jsx("div", { style: { width: `${ff}%` } }) }),
        /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__layout", children: [
          /* @__PURE__ */ s.jsx("aside", { className: "tfdWizard__steps", "aria-label": "Wizard Schritte", children: ft.map((f, y) => {
            const k = [
              y === h ? "active" : "",
              y < h ? "done" : ""
            ].filter(Boolean).join(" ");
            return /* @__PURE__ */ s.jsxs(
              "button",
              {
                type: "button",
                className: k,
                onClick: () => {
                  (o || y <= h) && (g(y), c(""));
                },
                "data-testid": `step-${f.key}`,
                children: [
                  /* @__PURE__ */ s.jsx("b", { children: y < h ? /* @__PURE__ */ s.jsx("svg", { viewBox: "0 0 24 24", "aria-hidden": "true", focusable: "false", children: /* @__PURE__ */ s.jsx("path", { d: "M5 12.5l4.2 4.2L19 7" }) }) : y + 1 }),
                  /* @__PURE__ */ s.jsx("span", { children: /* @__PURE__ */ s.jsx(ae, { target: f.id ? { target: "step", id: f.id, field: "label" } : null, value: f.label, title: "Schritt: Bezeichnung", pencil: !0 }) })
                ]
              },
              f.key
            );
          }) }),
          /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__body", children: [
            /* @__PURE__ */ s.jsx("main", { className: "tfdWizard__mainPane", children: Of() }),
            Pf()
          ] })
        ] }),
        /* @__PURE__ */ s.jsxs("div", { className: "tfdWizard__actions", children: [
          /* @__PURE__ */ s.jsx(
            "button",
            {
              type: "button",
              onClick: Ef,
              disabled: h === 0,
              "data-testid": "wizard-back-button",
              children: /* @__PURE__ */ s.jsx(O, { k: "nav.back", pencil: !0 })
            }
          ),
          we.type === "contact" ? /* @__PURE__ */ s.jsx(
            "button",
            {
              type: "button",
              onClick: Cf,
              disabled: !fl || N,
              "data-testid": "wizard-submit-button",
              children: N ? /* @__PURE__ */ s.jsx(O, { k: "nav.sending" }) : /* @__PURE__ */ s.jsx(ae, { target: pt("package", nr, "ctaLabel"), value: re.cta, title: "Paket: Button-Text", pencil: !0 })
            }
          ) : /* @__PURE__ */ s.jsx(
            "button",
            {
              type: "button",
              onClick: jf,
              disabled: !fl,
              "data-testid": "wizard-next-button",
              children: /* @__PURE__ */ s.jsx(O, { k: "nav.next", pencil: !0 })
            }
          )
        ] }),
        zf(),
        o && sf && /* @__PURE__ */ s.jsx(Fh, { clientFields: xf, onClose: () => oa(!1) }),
        o && (Ve == null ? void 0 : Ve.kind) === "question" && /* @__PURE__ */ s.jsx(
          $h,
          {
            stepType: Ve.step.type,
            stepLabel: Ve.step.label,
            busy: yn,
            onSubmit: (f) => vf(Ve.step, f),
            onClose: () => vn(null)
          }
        ),
        o && (Ve == null ? void 0 : Ve.kind) === "option" && /* @__PURE__ */ s.jsx(
          Uh,
          {
            questionTitle: Ve.question.title,
            withText: Ve.question.fieldType == null,
            busy: yn,
            onSubmit: (f) => yf(Ve.question, f),
            onClose: () => vn(null)
          }
        ),
        o && qt && /* @__PURE__ */ s.jsx(
          Oh,
          {
            request: qt,
            onApply: mf,
            onClose: () => il(null)
          },
          Xn(qt.target)
        )
      ]
    }
  ) });
}
class ig extends HTMLElement {
  constructor() {
    super(...arguments);
    Ri(this, "root");
    Ri(this, "mount");
  }
  connectedCallback() {
    if (this.root)
      return;
    this.mount = document.createElement("div"), this.appendChild(this.mount);
    const n = this.getAttribute("client-id") || "no1", r = this.getAttribute("api-base-url") || "", l = this.getAttribute("primary-color") || "#E31E24", o = (this.getAttribute("theme") || "light") === "dark" ? "dark" : "light", a = this.getAttribute("edit-mode") === "1", u = this.getAttribute("edit-csrf") || "";
    this.style.setProperty("--partner-wizard-primary", l), this.root = Zd(this.mount), this.root.render(
      /* @__PURE__ */ s.jsx(
        lg,
        {
          clientId: n,
          apiBaseUrl: r,
          primaryColor: l,
          theme: o,
          editMode: a,
          editCsrf: u
        }
      )
    );
  }
  disconnectedCallback() {
    var n;
    (n = this.root) == null || n.unmount(), this.root = void 0, this.mount = void 0;
  }
}
customElements.get("tfd-partner-wizard") || customElements.define("tfd-partner-wizard", ig);
export {
  lg as PartnerWizard
};
