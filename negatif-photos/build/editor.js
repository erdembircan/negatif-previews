(() => {
  var __create = Object.create;
  var __defProp = Object.defineProperty;
  var __getOwnPropDesc = Object.getOwnPropertyDescriptor;
  var __getOwnPropNames = Object.getOwnPropertyNames;
  var __getProtoOf = Object.getPrototypeOf;
  var __hasOwnProp = Object.prototype.hasOwnProperty;
  var __commonJS = (cb, mod) => function __require() {
    try {
      return mod || (0, cb[__getOwnPropNames(cb)[0]])((mod = { exports: {} }).exports, mod), mod.exports;
    } catch (e) {
      throw mod = 0, e;
    }
  };
  var __copyProps = (to, from, except, desc) => {
    if (from && typeof from === "object" || typeof from === "function") {
      for (let key of __getOwnPropNames(from))
        if (!__hasOwnProp.call(to, key) && key !== except)
          __defProp(to, key, { get: () => from[key], enumerable: !(desc = __getOwnPropDesc(from, key)) || desc.enumerable });
    }
    return to;
  };
  var __toESM = (mod, isNodeMode, target) => (target = mod != null ? __create(__getProtoOf(mod)) : {}, __copyProps(
    // If the importer is in node compatibility mode or this is not an ESM
    // file that has been converted to a CommonJS file using a Babel-
    // compatible transform (i.e. "__esModule" has not been set), then set
    // "default" to the CommonJS "module.exports" for node compatibility.
    isNodeMode || !mod || !mod.__esModule ? __defProp(target, "default", { value: mod, enumerable: true }) : target,
    mod
  ));

  // wordpress-global:@wordpress/element
  var require_element = __commonJS({
    "wordpress-global:@wordpress/element"(exports, module) {
      module.exports = window.wp.element;
    }
  });

  // wordpress-global:@wordpress/plugins
  var require_plugins = __commonJS({
    "wordpress-global:@wordpress/plugins"(exports, module) {
      module.exports = window.wp.plugins;
    }
  });

  // wordpress-global:@wordpress/i18n
  var require_i18n = __commonJS({
    "wordpress-global:@wordpress/i18n"(exports, module) {
      module.exports = window.wp.i18n;
    }
  });

  // wordpress-global:@wordpress/components
  var require_components = __commonJS({
    "wordpress-global:@wordpress/components"(exports, module) {
      module.exports = window.wp.components;
    }
  });

  // wordpress-global:@wordpress/editor
  var require_editor = __commonJS({
    "wordpress-global:@wordpress/editor"(exports, module) {
      module.exports = window.wp.editor;
    }
  });

  // wordpress-global:@wordpress/data
  var require_data = __commonJS({
    "wordpress-global:@wordpress/data"(exports, module) {
      module.exports = window.wp.data;
    }
  });

  // wordpress-global:@wordpress/block-editor
  var require_block_editor = __commonJS({
    "wordpress-global:@wordpress/block-editor"(exports, module) {
      module.exports = window.wp.blockEditor;
    }
  });

  // wordpress-global:@wordpress/html-entities
  var require_html_entities = __commonJS({
    "wordpress-global:@wordpress/html-entities"(exports, module) {
      module.exports = window.wp.htmlEntities;
    }
  });

  // negatif-photos/src/editor.tsx
  var import_element7 = __toESM(require_element());
  var import_plugins = __toESM(require_plugins());

  // negatif-photos/src/editor/prepublish.tsx
  var import_element = __toESM(require_element(), 1);
  var import_i18n = __toESM(require_i18n(), 1);
  var import_components = __toESM(require_components(), 1);
  var import_editor = __toESM(require_editor(), 1);
  var import_data = __toESM(require_data(), 1);

  // negatif-photos/src/lib/checks.ts
  function remindersFor(photo) {
    const missing = [];
    if (photo.title.trim() === "") {
      missing.push("title");
    }
    if (photo.description.trim() === "") {
      missing.push("description");
    }
    if (!photo.hasSeries) {
      missing.push("series");
    }
    if (!photo.hasPlace) {
      missing.push("place");
    }
    return missing;
  }

  // negatif-photos/src/lib/tab.ts
  var DOCUMENT_AREA = "edit-post/document";
  var BLOCK_AREA = "edit-post/block";
  function createPhotoTabKeeper(options) {
    const windowMs = options.windowMs ?? 1e3;
    let selected = null;
    let armedAt = null;
    return {
      update(state) {
        const time = options.now();
        if (state.selectedBlockId !== selected) {
          selected = state.selectedBlockId;
          armedAt = selected === null ? null : time;
        }
        if (armedAt === null) {
          return false;
        }
        if (time - armedAt > windowMs) {
          armedAt = null;
          return false;
        }
        if (state.activeArea === BLOCK_AREA) {
          armedAt = null;
          return true;
        }
        return false;
      }
    };
  }

  // negatif-photos/src/editor/focus.ts
  function canvasDocument() {
    const frame = document.querySelector(
      'iframe[name="editor-canvas"]'
    );
    return frame?.contentDocument ?? document;
  }
  var stopMoving = null;
  function focusWhenReady(find) {
    stopMoving?.();
    const documents = /* @__PURE__ */ new Set([document, canvasDocument()]);
    const events = ["pointerdown", "keydown"];
    let attempts = 0;
    let held = 0;
    let timer = 0;
    const stop = () => {
      window.clearTimeout(timer);
      for (const target of documents) {
        for (const event of events) {
          target.removeEventListener(event, stop, true);
        }
      }
      if (stopMoving === stop) {
        stopMoving = null;
      }
    };
    const tick = () => {
      const element = find();
      attempts++;
      if (element) {
        if (element.ownerDocument.activeElement === element) {
          held++;
        } else {
          held = 0;
          element.focus();
        }
      }
      if (held < 3 && attempts < 40) {
        timer = window.setTimeout(tick, 50);
      } else {
        stop();
      }
    };
    for (const target of documents) {
      for (const event of events) {
        target.addEventListener(event, stop, true);
      }
    }
    stopMoving = stop;
    tick();
  }

  // negatif-photos/src/editor/prepublish.tsx
  var REMINDERS = ["title", "description", "series", "place"];
  function showPanel(panel) {
    (0, import_data.dispatch)("core/interface").enableComplementaryArea(
      "core",
      DOCUMENT_AREA
    );
    const name = `negatif-photos/${panel}`;
    if (!(0, import_data.select)("core/editor").isEditorPanelOpened(name)) {
      (0, import_data.dispatch)("core/editor").toggleEditorPanelOpened(name);
    }
  }
  function controlFor(reminder) {
    switch (reminder) {
      case "title":
        return canvasDocument().querySelector(
          ".editor-post-title__input"
        );
      case "description":
        return document.querySelector(
          ".negatif-photos-description-panel textarea"
        );
      case "place":
        return document.querySelector(
          ".negatif-photos-place-panel input"
        ) ?? document.querySelector(
          ".negatif-photos-place-panel .negatif-photos-add-place"
        );
      case "series":
        return document.querySelector(
          '.negatif-photos-series-panel input[type="radio"]'
        ) ?? document.querySelector(
          ".negatif-photos-series-panel .components-button.is-link"
        );
    }
  }
  function Reminders() {
    const missing = (0, import_data.useSelect)((read) => {
      const editor = read("core/editor");
      return remindersFor({
        title: editor.getEditedPostAttribute("title"),
        description: editor.getEditedPostAttribute("meta")?.negatif_photos_description ?? "",
        hasSeries: (editor.getEditedPostAttribute("negatif_series") ?? []).length > 0,
        hasPlace: (editor.getEditedPostAttribute("negatif_place") ?? []).length > 0
      });
    }, []);
    const { closePublishSidebar } = (0, import_data.useDispatch)("core/editor");
    const names = {
      title: (0, import_i18n.__)("Title", "negatif-photos"),
      description: (0, import_i18n.__)("Alt text", "negatif-photos"),
      series: (0, import_i18n.__)("Series", "negatif-photos"),
      place: (0, import_i18n.__)("Place", "negatif-photos")
    };
    const explanations = {
      title: (0, import_i18n.__)(
        "The title names the photograph on its page.",
        "negatif-photos"
      ),
      description: (0, import_i18n.__)(
        "Alt text lets screen readers describe the photograph.",
        "negatif-photos"
      ),
      series: (0, import_i18n.__)(
        "A series gives the photograph a frame number and neighbours.",
        "negatif-photos"
      ),
      place: (0, import_i18n.__)(
        "The place shows under the photograph, before the year.",
        "negatif-photos"
      )
    };
    const fixes = {
      title: (0, import_i18n.__)("Add a title", "negatif-photos"),
      description: (0, import_i18n.__)("Add alt text", "negatif-photos"),
      series: (0, import_i18n.__)("Choose a series", "negatif-photos"),
      place: (0, import_i18n.__)("Add a place", "negatif-photos")
    };
    function fix(reminder) {
      closePublishSidebar();
      if (reminder !== "title") {
        showPanel(reminder);
      }
      focusWhenReady(() => controlFor(reminder));
    }
    return /* @__PURE__ */ (0, import_element.createElement)("ul", { className: "negatif-photos-checks" }, REMINDERS.map(
      (reminder) => missing.includes(reminder) ? /* @__PURE__ */ (0, import_element.createElement)("li", { key: reminder, className: "is-missing" }, /* @__PURE__ */ (0, import_element.createElement)(
        import_components.Button,
        {
          className: "negatif-photos-checks-info",
          icon: "info-outline",
          label: explanations[reminder],
          showTooltip: true,
          size: "small"
        }
      ), /* @__PURE__ */ (0, import_element.createElement)(
        import_components.Button,
        {
          variant: "link",
          onClick: () => fix(reminder)
        },
        fixes[reminder]
      )) : /* @__PURE__ */ (0, import_element.createElement)("li", { key: reminder, className: "is-met" }, /* @__PURE__ */ (0, import_element.createElement)(import_components.Dashicon, { icon: "yes-alt", "aria-hidden": "true" }), /* @__PURE__ */ (0, import_element.createElement)("span", null, names[reminder]))
    ));
  }
  function PrePublishPanel() {
    return /* @__PURE__ */ (0, import_element.createElement)(
      import_editor.PluginPrePublishPanel,
      {
        title: (0, import_i18n.__)("Before publishing", "negatif-photos"),
        initialOpen: true
      },
      /* @__PURE__ */ (0, import_element.createElement)(Reminders, null)
    );
  }

  // negatif-photos/src/editor/behaviour.ts
  var import_element3 = __toESM(require_element(), 1);
  var import_i18n3 = __toESM(require_i18n(), 1);
  var import_data3 = __toESM(require_data(), 1);

  // negatif-photos/src/lib/refusal.ts
  var INCOMPLETE_CODE = "negatif_photos_incomplete";
  function isIncompleteRefusal(error) {
    return typeof error === "object" && error !== null && Reflect.get(error, "code") === INCOMPLETE_CODE;
  }

  // negatif-photos/src/shared/photograph.ts
  var import_element2 = __toESM(require_element(), 1);
  var import_i18n2 = __toESM(require_i18n(), 1);
  var import_data2 = __toESM(require_data(), 1);

  // negatif-photos/src/lib/files.ts
  var ACCEPTED_TYPES = [
    "image/jpeg",
    "image/png",
    "image/webp",
    "image/avif"
  ];
  var ACCEPT = ACCEPTED_TYPES.join(",");
  function isAcceptedPhoto(mimeType) {
    return ACCEPTED_TYPES.includes(mimeType);
  }
  function fileSize(bytes) {
    const kilobytes = Math.max(1, Math.round(bytes / 1e3));
    if (kilobytes < 1e3) {
      return `${kilobytes} KB`;
    }
    return `${(bytes / 1e6).toFixed(1)} MB`;
  }
  function fileName(url) {
    const last = url.split(/[?#]/)[0]?.split("/").pop() ?? "";
    try {
      return decodeURIComponent(last);
    } catch {
      return last;
    }
  }
  function fileSummary(width, height, bytes) {
    return [
      width && height ? `${width} \xD7 ${height}` : "",
      bytes ? fileSize(bytes) : ""
    ].filter((part) => part !== "").join(" \xB7 ");
  }

  // negatif-photos/src/shared/photograph.ts
  var VIEW = { context: "view" };
  function usePhotograph() {
    return (0, import_data2.useSelect)((select3) => {
      const id = select3("core/editor").getEditedPostAttribute("featured_media");
      if (!id) {
        return { id: 0, media: null, loading: false };
      }
      const core = select3("core");
      const media = core.getMedia(id, VIEW) ?? null;
      return {
        id,
        media,
        loading: media === null && !core.hasFinishedResolution("getMedia", [id, VIEW])
      };
    }, []);
  }
  function useHasPhotograph() {
    return (0, import_data2.useSelect)(
      (select3) => Number(
        select3("core/editor").getEditedPostAttribute(
          "featured_media"
        )
      ) > 0,
      []
    );
  }
  var PHOTO_ACCEPT = ACCEPT;
  function usePhotographChooser() {
    const { editPost } = (0, import_data2.useDispatch)("core/editor");
    const mediaUpload = (0, import_data2.useSelect)(
      (select3) => select3("core/block-editor").getSettings().mediaUpload,
      []
    );
    const choose = (0, import_element2.useCallback)(
      (id) => editPost({ featured_media: id }),
      [editPost]
    );
    const upload = (0, import_element2.useCallback)(
      (file, handlers) => {
        if (!isAcceptedPhoto(file.type)) {
          handlers.onError(
            (0, import_i18n2.__)(
              "This file isn't a photograph Negatif can read. Use a JPEG, PNG, WebP or AVIF file.",
              "negatif-photos"
            )
          );
          return;
        }
        if (!mediaUpload) {
          return;
        }
        let finished = false;
        handlers.onStart?.();
        mediaUpload({
          allowedTypes: ["image"],
          filesList: [file],
          onFileChange: (files) => {
            const uploaded = files[0];
            if (finished || !uploaded?.id || uploaded.url?.startsWith("blob:")) {
              return;
            }
            finished = true;
            editPost({ featured_media: uploaded.id });
            handlers.onDone?.();
          },
          onError: (error) => {
            if (!finished) {
              finished = true;
              handlers.onError(
                typeof error === "string" ? error : error.message
              );
            }
          }
        });
      },
      [editPost, mediaUpload]
    );
    return { choose, canUpload: mediaUpload !== void 0, upload };
  }

  // negatif-photos/src/editor/behaviour.ts
  var PANELS = ["description", "series", "place", "file"];
  function openPanelsOnce() {
    if ((0, import_data3.select)("core/preferences").get("negatif-photos", "panelsOpened") === true) {
      return;
    }
    for (const panel of PANELS) {
      const name = `negatif-photos/${panel}`;
      if (!(0, import_data3.select)("core/editor").isEditorPanelOpened(name)) {
        (0, import_data3.dispatch)("core/editor").toggleEditorPanelOpened(name);
      }
    }
    (0, import_data3.dispatch)("core/preferences").set(
      "negatif-photos",
      "panelsOpened",
      true
    );
  }
  function useOpenPanelsOnce() {
    (0, import_element3.useEffect)(() => {
      openPanelsOnce();
      return (0, import_data3.subscribe)(openPanelsOnce);
    }, []);
  }
  function useRemoveCorePanels() {
    (0, import_element3.useEffect)(() => {
      (0, import_data3.dispatch)("core/editor").removeEditorPanel("featured-image");
      (0, import_data3.dispatch)("core/editor").removeEditorPanel(
        "taxonomy-panel-negatif_series"
      );
      (0, import_data3.dispatch)("core/editor").removeEditorPanel(
        "taxonomy-panel-negatif_place"
      );
    }, []);
  }
  function useKeepPhotoTab() {
    (0, import_element3.useEffect)(() => {
      const keeper = createPhotoTabKeeper({ now: () => Date.now() });
      return (0, import_data3.subscribe)(() => {
        const show = keeper.update({
          selectedBlockId: (0, import_data3.select)("core/block-editor").getSelectedBlockClientId(),
          activeArea: (0, import_data3.select)("core/interface").getActiveComplementaryArea(
            "core"
          ) ?? null
        });
        if (show) {
          (0, import_data3.dispatch)("core/interface").enableComplementaryArea(
            "core",
            DOCUMENT_AREA
          );
        }
      });
    }, []);
  }
  var SAVING_LOCK = "negatif-photos";
  function usePublishLock() {
    const hasPhotograph = useHasPhotograph();
    const published = (0, import_data3.useSelect)(
      (read) => read("core/editor").isCurrentPostPublished(),
      []
    );
    const { lockPostSaving, unlockPostSaving } = (0, import_data3.useDispatch)("core/editor");
    const locked = !hasPhotograph && !published;
    (0, import_element3.useEffect)(() => {
      if (locked) {
        lockPostSaving(SAVING_LOCK);
      } else {
        unlockPostSaving(SAVING_LOCK);
      }
      return () => unlockPostSaving(SAVING_LOCK);
    }, [locked, lockPostSaving, unlockPostSaving]);
  }
  var INCOMPLETE_NOTICE = "negatif-photos-incomplete";
  function useIncompleteNotice() {
    const refused = (0, import_data3.useSelect)(
      (read) => isIncompleteRefusal(
        read("core").getLastEntitySaveError(
          "postType",
          "negatif_photo",
          read("core/editor").getCurrentPostId()
        )
      ),
      []
    );
    const { createErrorNotice, removeNotice } = (0, import_data3.useDispatch)("core/notices");
    const { editPost, closePublishSidebar } = (0, import_data3.useDispatch)("core/editor");
    (0, import_element3.useEffect)(() => {
      if (refused) {
        const saved = (0, import_data3.select)("core/editor").getCurrentPostAttribute("status");
        editPost({
          status: saved === void 0 || saved === "auto-draft" ? "draft" : saved
        });
        closePublishSidebar();
        createErrorNotice(
          (0, import_i18n3.__)(
            "A photo needs a photograph before it can be published.",
            "negatif-photos"
          ),
          { id: INCOMPLETE_NOTICE, isDismissible: true }
        );
      } else {
        removeNotice(INCOMPLETE_NOTICE);
      }
    }, [
      refused,
      createErrorNotice,
      removeNotice,
      editPost,
      closePublishSidebar
    ]);
  }

  // negatif-photos/src/editor/panels.tsx
  var import_element6 = __toESM(require_element(), 1);
  var import_i18n4 = __toESM(require_i18n(), 1);
  var import_block_editor = __toESM(require_block_editor(), 1);
  var import_components2 = __toESM(require_components(), 1);
  var import_editor2 = __toESM(require_editor(), 1);
  var import_html_entities3 = __toESM(require_html_entities(), 1);
  var import_data6 = __toESM(require_data(), 1);

  // negatif-photos/src/lib/places.ts
  function findPlace(places, name) {
    const wanted = name.trim().toLocaleLowerCase();
    if (wanted === "") {
      return void 0;
    }
    return places.find(
      (place) => place.name.trim().toLocaleLowerCase() === wanted
    );
  }

  // negatif-photos/src/shared/place.ts
  var import_element4 = __toESM(require_element(), 1);
  var import_html_entities = __toESM(require_html_entities(), 1);
  var import_data4 = __toESM(require_data(), 1);
  var QUERY = { per_page: -1, context: "view" };
  function usePlace() {
    const { terms, loaded, id } = (0, import_data4.useSelect)((select3) => {
      const core = select3("core");
      return {
        terms: core.getEntityRecords(
          "taxonomy",
          "negatif_place",
          QUERY
        ),
        loaded: core.hasFinishedResolution("getEntityRecords", [
          "taxonomy",
          "negatif_place",
          QUERY
        ]),
        id: select3("core/editor").getEditedPostAttribute(
          "negatif_place"
        )?.[0] ?? null
      };
    }, []);
    const places = (0, import_element4.useMemo)(
      () => (terms ?? []).map((term) => ({
        id: term.id,
        name: (0, import_html_entities.decodeEntities)(term.name)
      })),
      [terms]
    );
    return {
      places,
      loaded,
      id,
      name: places.find((place) => place.id === id)?.name ?? ""
    };
  }

  // negatif-photos/src/shared/series.ts
  var import_element5 = __toESM(require_element(), 1);
  var import_html_entities2 = __toESM(require_html_entities(), 1);
  var import_data5 = __toESM(require_data(), 1);
  function usePhotoDetails() {
    return (0, import_data5.useSelect)((select3) => {
      const editor = select3("core/editor");
      return {
        meta: editor.getEditedPostAttribute("meta") ?? {},
        dateGmt: editor.getEditedPostAttribute("date_gmt") ?? null,
        postId: editor.getCurrentPostId()
      };
    }, []);
  }

  // negatif-photos/src/editor/panels.tsx
  function restError(error) {
    return typeof error === "object" && error !== null ? error : {};
  }
  function DescriptionPanel() {
    const { meta } = usePhotoDetails();
    const { editPost } = (0, import_data6.useDispatch)("core/editor");
    const hasPhotograph = useHasPhotograph();
    if (!hasPhotograph) {
      return null;
    }
    return /* @__PURE__ */ (0, import_element6.createElement)(
      import_editor2.PluginDocumentSettingPanel,
      {
        name: "description",
        title: (0, import_i18n4.__)("Alt text", "negatif-photos"),
        className: "negatif-photos-description-panel"
      },
      /* @__PURE__ */ (0, import_element6.createElement)(
        import_components2.TextareaControl,
        {
          label: (0, import_i18n4.__)("Alt text", "negatif-photos"),
          hideLabelFromVision: true,
          help: (0, import_i18n4.__)(
            "Describes the photograph for people who can't see it. Screen readers read it aloud; it isn't shown on the page.",
            "negatif-photos"
          ),
          placeholder: (0, import_i18n4.__)(
            "What the photograph shows",
            "negatif-photos"
          ),
          rows: 3,
          value: meta.negatif_photos_description ?? "",
          onChange: (value) => editPost({ meta: { negatif_photos_description: value } })
        }
      )
    );
  }
  function SeriesPanel() {
    const { terms, selected, canCreate } = (0, import_data6.useSelect)((select3) => {
      const core = select3("core");
      return {
        terms: core.getEntityRecords("taxonomy", "negatif_series", {
          per_page: -1,
          context: "view"
        }) ?? [],
        selected: select3("core/editor").getEditedPostAttribute(
          "negatif_series"
        )?.[0] ?? null,
        canCreate: core.canUser("create", {
          kind: "taxonomy",
          name: "negatif_series"
        }) === true
      };
    }, []);
    const { editPost } = (0, import_data6.useDispatch)("core/editor");
    const { saveEntityRecord } = (0, import_data6.useDispatch)("core");
    const [adding, setAdding] = (0, import_element6.useState)(false);
    const [name, setName] = (0, import_element6.useState)("");
    const [failed, setFailed] = (0, import_element6.useState)(false);
    const hasPhotograph = useHasPhotograph();
    function choose(id) {
      editPost({ negatif_series: [id] });
      setName("");
      setAdding(false);
      setFailed(false);
    }
    async function add() {
      const trimmed = name.trim();
      if (trimmed === "") {
        return;
      }
      try {
        const term = await saveEntityRecord(
          "taxonomy",
          "negatif_series",
          { name: trimmed },
          { throwOnError: true }
        );
        choose(term.id);
      } catch (error) {
        const { code, data } = restError(error);
        if (code === "term_exists" && data?.term_id) {
          choose(data.term_id);
        } else {
          setFailed(true);
        }
      }
    }
    if (!hasPhotograph) {
      return null;
    }
    return /* @__PURE__ */ (0, import_element6.createElement)(
      import_editor2.PluginDocumentSettingPanel,
      {
        name: "series",
        title: (0, import_i18n4.__)("Series", "negatif-photos"),
        className: "negatif-photos-series-panel"
      },
      terms.length === 0 ? /* @__PURE__ */ (0, import_element6.createElement)("p", null, (0, import_i18n4.__)("No series yet.", "negatif-photos")) : /* @__PURE__ */ (0, import_element6.createElement)(
        import_components2.RadioControl,
        {
          label: (0, import_i18n4.__)("Series", "negatif-photos"),
          hideLabelFromVision: true,
          selected: selected === null ? null : String(selected),
          options: terms.map((term) => ({
            label: (0, import_html_entities3.decodeEntities)(term.name),
            value: String(term.id)
          })),
          onChange: (value) => choose(Number(value))
        }
      ),
      canCreate && !adding && /* @__PURE__ */ (0, import_element6.createElement)(
        import_components2.Button,
        {
          variant: "link",
          className: "negatif-photos-add-series",
          onClick: () => setAdding(true)
        },
        (0, import_i18n4.__)("Add a series", "negatif-photos")
      ),
      canCreate && adding && /* @__PURE__ */ (0, import_element6.createElement)(import_element6.Fragment, null, /* @__PURE__ */ (0, import_element6.createElement)(
        import_components2.TextControl,
        {
          label: (0, import_i18n4.__)("New series", "negatif-photos"),
          value: name,
          onChange: setName
        }
      ), /* @__PURE__ */ (0, import_element6.createElement)(import_components2.Button, { variant: "secondary", onClick: () => void add() }, (0, import_i18n4.__)("Add", "negatif-photos"))),
      failed && /* @__PURE__ */ (0, import_element6.createElement)(import_components2.Notice, { status: "error", isDismissible: false }, (0, import_i18n4.__)("The series couldn't be added.", "negatif-photos"))
    );
  }
  function PlacePanel() {
    const { places, loaded, id } = usePlace();
    const canCreate = (0, import_data6.useSelect)(
      (select3) => select3("core").canUser("create", {
        kind: "taxonomy",
        name: "negatif_place"
      }) === true,
      []
    );
    const { editPost } = (0, import_data6.useDispatch)("core/editor");
    const { saveEntityRecord } = (0, import_data6.useDispatch)("core");
    const [adding, setAdding] = (0, import_element6.useState)(false);
    const [name, setName] = (0, import_element6.useState)("");
    const [failed, setFailed] = (0, import_element6.useState)(false);
    const hasPhotograph = useHasPhotograph();
    function choose(placeId) {
      editPost({ negatif_place: [placeId] });
      setName("");
      setAdding(false);
      setFailed(false);
    }
    function clear() {
      editPost({ negatif_place: [] });
    }
    async function add() {
      const trimmed = name.trim();
      if (trimmed === "") {
        return;
      }
      const known = findPlace(places, trimmed);
      if (known) {
        choose(known.id);
        return;
      }
      try {
        const term = await saveEntityRecord(
          "taxonomy",
          "negatif_place",
          { name: trimmed },
          { throwOnError: true }
        );
        choose(term.id);
      } catch (error) {
        const { code, data } = restError(error);
        if (code === "term_exists" && data?.term_id) {
          choose(data.term_id);
        } else {
          setFailed(true);
        }
      }
    }
    if (!hasPhotograph) {
      return null;
    }
    return /* @__PURE__ */ (0, import_element6.createElement)(
      import_editor2.PluginDocumentSettingPanel,
      {
        name: "place",
        title: (0, import_i18n4.__)("Place", "negatif-photos"),
        className: "negatif-photos-place-panel"
      },
      loaded && places.length === 0 && /* @__PURE__ */ (0, import_element6.createElement)("p", null, (0, import_i18n4.__)("No places yet.", "negatif-photos")),
      places.length > 0 && /* @__PURE__ */ (0, import_element6.createElement)(
        import_components2.ComboboxControl,
        {
          label: (0, import_i18n4.__)("Place", "negatif-photos"),
          hideLabelFromVision: true,
          placeholder: (0, import_i18n4.__)("Where it was taken", "negatif-photos"),
          allowReset: true,
          __next40pxDefaultSize: true,
          value: id === null ? null : String(id),
          options: places.map((place) => ({
            label: place.name,
            value: String(place.id)
          })),
          onChange: (value) => value ? choose(Number(value)) : clear()
        }
      ),
      canCreate && !adding && /* @__PURE__ */ (0, import_element6.createElement)(
        import_components2.Button,
        {
          variant: "link",
          className: "negatif-photos-add-place",
          onClick: () => setAdding(true)
        },
        (0, import_i18n4.__)("Add a place", "negatif-photos")
      ),
      canCreate && adding && /* @__PURE__ */ (0, import_element6.createElement)(import_element6.Fragment, null, /* @__PURE__ */ (0, import_element6.createElement)(
        import_components2.TextControl,
        {
          label: (0, import_i18n4.__)("New place", "negatif-photos"),
          value: name,
          onChange: setName
        }
      ), /* @__PURE__ */ (0, import_element6.createElement)(import_components2.Button, { variant: "secondary", onClick: () => void add() }, (0, import_i18n4.__)("Add", "negatif-photos"))),
      failed && /* @__PURE__ */ (0, import_element6.createElement)(import_components2.Notice, { status: "error", isDismissible: false }, (0, import_i18n4.__)("The place couldn't be added.", "negatif-photos"))
    );
  }
  function FilePanel() {
    const { media } = usePhotograph();
    const { choose, canUpload, upload } = usePhotographChooser();
    const { createErrorNotice } = (0, import_data6.useDispatch)("core/notices");
    const input = (0, import_element6.useRef)(null);
    if (media === null) {
      return null;
    }
    return /* @__PURE__ */ (0, import_element6.createElement)(
      import_editor2.PluginDocumentSettingPanel,
      {
        name: "file",
        title: (0, import_i18n4.__)("File", "negatif-photos"),
        className: "negatif-photos-file-panel"
      },
      /* @__PURE__ */ (0, import_element6.createElement)("div", { className: "negatif-photos-file" }, /* @__PURE__ */ (0, import_element6.createElement)("dl", null, /* @__PURE__ */ (0, import_element6.createElement)("dt", null, (0, import_i18n4.__)("Name", "negatif-photos")), /* @__PURE__ */ (0, import_element6.createElement)("dd", null, fileName(media.source_url)), /* @__PURE__ */ (0, import_element6.createElement)("dt", null, (0, import_i18n4.__)("Size", "negatif-photos")), /* @__PURE__ */ (0, import_element6.createElement)("dd", null, fileSummary(
        media.media_details.width,
        media.media_details.height,
        media.media_details.filesize
      ))), canUpload && /* @__PURE__ */ (0, import_element6.createElement)("div", { className: "negatif-photos-file-actions" }, /* @__PURE__ */ (0, import_element6.createElement)(
        import_components2.Button,
        {
          variant: "secondary",
          onClick: () => input.current?.click()
        },
        (0, import_i18n4.__)("Replace", "negatif-photos")
      ), /* @__PURE__ */ (0, import_element6.createElement)(
        import_block_editor.MediaUpload,
        {
          allowedTypes: ["image"],
          title: (0, import_i18n4.__)(
            "Choose a photograph",
            "negatif-photos"
          ),
          value: media.id,
          onSelect: (chosen) => choose(chosen.id),
          render: ({ open }) => /* @__PURE__ */ (0, import_element6.createElement)(import_components2.Button, { variant: "secondary", onClick: open }, (0, import_i18n4.__)("Media Library", "negatif-photos"))
        }
      )), canUpload && /* @__PURE__ */ (0, import_element6.createElement)(
        "input",
        {
          ref: input,
          type: "file",
          hidden: true,
          accept: PHOTO_ACCEPT,
          onChange: (event) => {
            const file = event.target.files?.[0];
            event.target.value = "";
            if (file) {
              upload(file, {
                onError: (message) => createErrorNotice(message, {
                  type: "snackbar"
                })
              });
            }
          }
        }
      ))
    );
  }
  function WaitingForPhotograph() {
    const hasPhotograph = useHasPhotograph();
    const { canUpload } = usePhotographChooser();
    if (hasPhotograph) {
      return null;
    }
    return /* @__PURE__ */ (0, import_element6.createElement)(import_editor2.PluginPostStatusInfo, { className: "negatif-photos-waiting" }, /* @__PURE__ */ (0, import_element6.createElement)("p", null, canUpload ? (0, import_i18n4.__)(
      "Load a photograph into the frame first. Its alt text, series and place go here.",
      "negatif-photos"
    ) : (0, import_i18n4.__)(
      "Once an editor or an administrator adds the photograph, its alt text, series and place go here.",
      "negatif-photos"
    )));
  }

  // negatif-photos/src/editor.tsx
  function PhotoEditor() {
    useOpenPanelsOnce();
    useRemoveCorePanels();
    useKeepPhotoTab();
    usePublishLock();
    useIncompleteNotice();
    return /* @__PURE__ */ (0, import_element7.createElement)(import_element7.Fragment, null, /* @__PURE__ */ (0, import_element7.createElement)(WaitingForPhotograph, null), /* @__PURE__ */ (0, import_element7.createElement)(DescriptionPanel, null), /* @__PURE__ */ (0, import_element7.createElement)(SeriesPanel, null), /* @__PURE__ */ (0, import_element7.createElement)(PlacePanel, null), /* @__PURE__ */ (0, import_element7.createElement)(FilePanel, null), /* @__PURE__ */ (0, import_element7.createElement)(PrePublishPanel, null));
  }
  (0, import_plugins.registerPlugin)("negatif-photos", { icon: "camera", render: PhotoEditor });
})();
