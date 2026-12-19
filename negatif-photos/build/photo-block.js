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

  // wordpress-global:@wordpress/core-data
  var require_core_data = __commonJS({
    "wordpress-global:@wordpress/core-data"(exports, module) {
      module.exports = window.wp.coreData;
    }
  });

  // wordpress-global:@wordpress/blocks
  var require_blocks = __commonJS({
    "wordpress-global:@wordpress/blocks"(exports, module) {
      module.exports = window.wp.blocks;
    }
  });

  // wordpress-global:@wordpress/element
  var require_element = __commonJS({
    "wordpress-global:@wordpress/element"(exports, module) {
      module.exports = window.wp.element;
    }
  });

  // wordpress-global:@wordpress/components
  var require_components = __commonJS({
    "wordpress-global:@wordpress/components"(exports, module) {
      module.exports = window.wp.components;
    }
  });

  // wordpress-global:@wordpress/block-editor
  var require_block_editor = __commonJS({
    "wordpress-global:@wordpress/block-editor"(exports, module) {
      module.exports = window.wp.blockEditor;
    }
  });

  // wordpress-global:@wordpress/i18n
  var require_i18n = __commonJS({
    "wordpress-global:@wordpress/i18n"(exports, module) {
      module.exports = window.wp.i18n;
    }
  });

  // wordpress-global:@wordpress/data
  var require_data = __commonJS({
    "wordpress-global:@wordpress/data"(exports, module) {
      module.exports = window.wp.data;
    }
  });

  // wordpress-global:@wordpress/html-entities
  var require_html_entities = __commonJS({
    "wordpress-global:@wordpress/html-entities"(exports, module) {
      module.exports = window.wp.htmlEntities;
    }
  });

  // negatif-photos/src/photo-block.tsx
  var import_core_data = __toESM(require_core_data());
  var import_blocks = __toESM(require_blocks());

  // negatif-photos/src/photo-block/edit.tsx
  var import_element6 = __toESM(require_element(), 1);
  var import_components = __toESM(require_components(), 1);
  var import_block_editor2 = __toESM(require_block_editor(), 1);

  // negatif-photos/src/lib/frame.ts
  function gmtSeconds(dateGmt) {
    if (!dateGmt) {
      return null;
    }
    const text = /(?:Z|[+-]\d\d:\d\d)$/.test(dateGmt) ? dateGmt : `${dateGmt}Z`;
    const milliseconds = Date.parse(text);
    return Number.isNaN(milliseconds) ? null : milliseconds / 1e3;
  }
  function frameOf(members, current) {
    const order = sorted([
      ...members.filter((member) => member.id !== current.id),
      current
    ]);
    return {
      frame: order.findIndex((member) => member.id === current.id) + 1,
      total: order.length
    };
  }
  function sorted(members) {
    return [...members].sort(
      (a, b) => a.taken - b.taken || a.date - b.date || a.id - b.id
    );
  }
  function lastMember(members, exclude) {
    const order = sorted(
      members.filter((member) => member.id !== exclude)
    );
    return order[order.length - 1] ?? null;
  }

  // negatif-photos/src/lib/sleeve.ts
  function twoDigits(frame) {
    return String(frame).padStart(2, "0");
  }
  function sleeveParts(input) {
    const missingSeries = input.seriesName === null || input.seriesName === "";
    const bold = [];
    if (!missingSeries && input.seriesName !== null) {
      bold.push(input.seriesName);
      if (input.frame !== null) {
        bold.push(twoDigits(input.frame));
      }
    }
    const rest = [
      input.place.trim(),
      input.year !== null && input.year > 0 ? String(input.year) : ""
    ].filter((part) => part !== "").join(", ");
    return { bold, rest, missingSeries };
  }
  function trimmed(value) {
    return value.toFixed(1).replace(/\.0$/, "");
  }
  function shutter(seconds) {
    const inverse = 1 / seconds;
    const denominator = Math.round(inverse);
    return denominator >= 2 && (Math.abs(inverse - denominator) <= 0.01 * denominator || seconds < 0.1) ? `1/${denominator}` : `${trimmed(Math.floor(seconds * 10 + 0.5) / 10)}s`;
  }
  function positive(value) {
    const number = Number(value);
    return value !== void 0 && number > 0 ? number : null;
  }
  function cameraLine(meta) {
    const aperture = positive(meta.aperture);
    const seconds = positive(meta.shutter_speed);
    const iso = positive(meta.iso);
    const parts = [
      meta.camera ?? "",
      meta.lens ?? "",
      aperture === null ? "" : `f/${trimmed(aperture)}`,
      seconds === null ? "" : shutter(seconds),
      iso === null ? "" : `ISO ${Math.round(iso)}`
    ].filter((part) => part !== "");
    return parts.length === 0 ? null : parts.join(" \xB7 ");
  }
  function yearOf(createdTimestamp, postDateGmt, now) {
    const created = Number(createdTimestamp);
    const seconds = created > 0 ? created : gmtSeconds(postDateGmt) ?? now ?? null;
    return seconds === null ? null : new Date(seconds * 1e3).getUTCFullYear();
  }

  // negatif-photos/src/shared/photograph.ts
  var import_element = __toESM(require_element(), 1);
  var import_i18n = __toESM(require_i18n(), 1);
  var import_data = __toESM(require_data(), 1);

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

  // negatif-photos/src/shared/photograph.ts
  var VIEW = { context: "view" };
  function usePhotograph() {
    return (0, import_data.useSelect)((select) => {
      const id = select("core/editor").getEditedPostAttribute("featured_media");
      if (!id) {
        return { id: 0, media: null, loading: false };
      }
      const core = select("core");
      const media = core.getMedia(id, VIEW) ?? null;
      return {
        id,
        media,
        loading: media === null && !core.hasFinishedResolution("getMedia", [id, VIEW])
      };
    }, []);
  }
  var PHOTO_ACCEPT = ACCEPT;
  function usePhotographChooser() {
    const { editPost } = (0, import_data.useDispatch)("core/editor");
    const mediaUpload = (0, import_data.useSelect)(
      (select) => select("core/block-editor").getSettings().mediaUpload,
      []
    );
    const choose = (0, import_element.useCallback)(
      (id) => editPost({ featured_media: id }),
      [editPost]
    );
    const upload = (0, import_element.useCallback)(
      (file, handlers) => {
        if (!isAcceptedPhoto(file.type)) {
          handlers.onError(
            (0, import_i18n.__)(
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

  // negatif-photos/src/shared/place.ts
  var import_element2 = __toESM(require_element(), 1);
  var import_html_entities = __toESM(require_html_entities(), 1);
  var import_data2 = __toESM(require_data(), 1);
  var QUERY = { per_page: -1, context: "view" };
  function usePlace() {
    const { terms, loaded, id } = (0, import_data2.useSelect)((select) => {
      const core = select("core");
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
        id: select("core/editor").getEditedPostAttribute(
          "negatif_place"
        )?.[0] ?? null
      };
    }, []);
    const places = (0, import_element2.useMemo)(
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
  var import_element3 = __toESM(require_element(), 1);
  var import_html_entities2 = __toESM(require_html_entities(), 1);
  var import_data3 = __toESM(require_data(), 1);
  function useSeriesInfo() {
    return (0, import_data3.useSelect)((select) => {
      const id = select("core/editor").getEditedPostAttribute(
        "negatif_series"
      )?.[0] ?? null;
      if (id === null) {
        return { id: null, name: null, members: [] };
      }
      const core = select("core");
      const terms = core.getEntityRecords(
        "taxonomy",
        "negatif_series",
        {
          per_page: -1,
          context: "view"
        }
      );
      const members = core.getEntityRecords(
        "postType",
        "negatif_photo",
        {
          negatif_series: id,
          status: "publish",
          per_page: -1,
          context: "view",
          _fields: "id,date_gmt,featured_media,negatif_photos_taken"
        }
      );
      const name = terms?.find((term) => term.id === id)?.name;
      return {
        id,
        name: name === void 0 ? null : (0, import_html_entities2.decodeEntities)(name),
        members: members ?? []
      };
    }, []);
  }
  function usePhotoDetails() {
    return (0, import_data3.useSelect)((select) => {
      const editor = select("core/editor");
      return {
        meta: editor.getEditedPostAttribute("meta") ?? {},
        dateGmt: editor.getEditedPostAttribute("date_gmt") ?? null,
        postId: editor.getCurrentPostId()
      };
    }, []);
  }
  function frameMembers(members) {
    return members.map((member) => ({
      id: member.id,
      taken: member.negatif_photos_taken,
      date: gmtSeconds(member.date_gmt) ?? 0
    }));
  }
  function useOpenedAt() {
    const opened = (0, import_element3.useRef)(null);
    if (opened.current === null) {
      opened.current = Math.floor(Date.now() / 1e3);
    }
    return opened.current;
  }

  // negatif-photos/src/photo-block/loader.tsx
  var import_element4 = __toESM(require_element(), 1);
  var import_i18n2 = __toESM(require_i18n(), 1);
  var import_block_editor = __toESM(require_block_editor(), 1);
  var import_data4 = __toESM(require_data(), 1);

  // negatif-photos/src/lib/pictures.ts
  function sidePictures(data) {
    const read = (key) => {
      const value = typeof data === "object" && data !== null ? Reflect.get(data, key) : void 0;
      return typeof value === "string" ? value : "";
    };
    return { before: read("frameBefore"), after: read("frameAfter") };
  }

  // negatif-photos/src/photo-block/loader.tsx
  function stripImage(media) {
    const sizes = media.media_details.sizes;
    return sizes?.medium?.source_url ?? sizes?.thumbnail?.source_url ?? media.source_url;
  }
  function Loader(props) {
    const { frame, neighbourMedia } = props;
    const { choose, canUpload, upload } = usePhotographChooser();
    const input = (0, import_element4.useRef)(null);
    const [isOver, setIsOver] = (0, import_element4.useState)(false);
    const [uploading, setUploading] = (0, import_element4.useState)(null);
    const [error, setError] = (0, import_element4.useState)("");
    const neighbour = (0, import_data4.useSelect)(
      (select) => neighbourMedia > 0 ? select("core").getMedia(neighbourMedia, {
        context: "view"
      }) ?? null : null,
      [neighbourMedia]
    );
    function take(file) {
      setError("");
      upload(file, {
        onStart: () => setUploading(file.name),
        onError: (message) => {
          setUploading(null);
          setError(message);
        },
        onDone: () => setUploading(null)
      });
    }
    const pictures = sidePictures(
      Reflect.get(window, "negatifPhotosEditor")
    );
    const beforePicture = neighbour ? stripImage(neighbour) : pictures.before;
    const previous = frame > 1 ? twoDigits(frame - 1) : "";
    return /* @__PURE__ */ (0, import_element4.createElement)(
      "div",
      {
        className: "negatif-photos-loader" + (isOver ? " is-over" : ""),
        onDragEnter: (event) => {
          event.preventDefault();
          setIsOver(canUpload);
        },
        onDragOver: (event) => {
          event.preventDefault();
          setIsOver(canUpload);
        },
        onDragLeave: (event) => {
          if (!event.currentTarget.contains(
            event.relatedTarget
          )) {
            setIsOver(false);
          }
        },
        onDrop: (event) => {
          event.preventDefault();
          event.stopPropagation();
          setIsOver(false);
          const file = event.dataTransfer.files[0];
          if (file && canUpload) {
            take(file);
          }
        }
      },
      /* @__PURE__ */ (0, import_element4.createElement)("div", { className: "negatif-photos-loader-row" }, /* @__PURE__ */ (0, import_element4.createElement)(
        "div",
        {
          className: "negatif-photos-loader-neighbour is-before",
          "aria-hidden": "true"
        },
        /* @__PURE__ */ (0, import_element4.createElement)("span", { className: "negatif-photos-loader-number" }, previous),
        beforePicture !== "" && /* @__PURE__ */ (0, import_element4.createElement)("img", { src: beforePicture, alt: "" })
      ), /* @__PURE__ */ (0, import_element4.createElement)("div", { className: "negatif-photos-loader-frame" }, /* @__PURE__ */ (0, import_element4.createElement)(
        "span",
        {
          className: "negatif-photos-loader-number",
          "aria-hidden": "true"
        },
        twoDigits(frame)
      ), uploading === null ? /* @__PURE__ */ (0, import_element4.createElement)("div", { className: "negatif-photos-loader-idle" }, /* @__PURE__ */ (0, import_element4.createElement)("p", { className: "negatif-photos-loader-title" }, (0, import_i18n2.__)("Load a negative", "negatif-photos")), error !== "" && /* @__PURE__ */ (0, import_element4.createElement)(
        "p",
        {
          className: "negatif-photos-loader-error",
          role: "alert"
        },
        error
      ), /* @__PURE__ */ (0, import_element4.createElement)("p", { className: "negatif-photos-loader-help" }, canUpload ? (0, import_i18n2.__)(
        "Drop a photograph here.",
        "negatif-photos"
      ) : (0, import_i18n2.__)(
        "Your account can't add photographs. Ask an editor or an administrator to add one.",
        "negatif-photos"
      )), canUpload && /* @__PURE__ */ (0, import_element4.createElement)("div", { className: "negatif-photos-loader-actions" }, /* @__PURE__ */ (0, import_element4.createElement)(
        "button",
        {
          type: "button",
          className: "negatif-photos-loader-button is-solid",
          onClick: () => input.current?.click()
        },
        (0, import_i18n2.__)("Upload", "negatif-photos")
      ), /* @__PURE__ */ (0, import_element4.createElement)(
        import_block_editor.MediaUpload,
        {
          allowedTypes: ["image"],
          title: (0, import_i18n2.__)(
            "Choose a photograph",
            "negatif-photos"
          ),
          onSelect: (media) => choose(media.id),
          render: ({ open }) => /* @__PURE__ */ (0, import_element4.createElement)(
            "button",
            {
              type: "button",
              className: "negatif-photos-loader-button",
              onClick: open
            },
            (0, import_i18n2.__)(
              "Media library",
              "negatif-photos"
            )
          )
        }
      ))) : /* @__PURE__ */ (0, import_element4.createElement)(
        "div",
        {
          className: "negatif-photos-loader-progress",
          role: "status"
        },
        /* @__PURE__ */ (0, import_element4.createElement)("p", { className: "negatif-photos-loader-stage" }, (0, import_i18n2.__)("Uploading", "negatif-photos")),
        /* @__PURE__ */ (0, import_element4.createElement)("p", { className: "negatif-photos-loader-file" }, uploading),
        /* @__PURE__ */ (0, import_element4.createElement)("div", { className: "negatif-photos-loader-track" }, /* @__PURE__ */ (0, import_element4.createElement)("i", null))
      )), /* @__PURE__ */ (0, import_element4.createElement)(
        "div",
        {
          className: "negatif-photos-loader-neighbour is-after",
          "aria-hidden": "true"
        },
        /* @__PURE__ */ (0, import_element4.createElement)("span", { className: "negatif-photos-loader-number" }, twoDigits(frame + 1)),
        pictures.after !== "" && /* @__PURE__ */ (0, import_element4.createElement)("img", { src: pictures.after, alt: "" })
      )),
      /* @__PURE__ */ (0, import_element4.createElement)("div", { className: "negatif-photos-loader-rebate", "aria-hidden": "true" }, /* @__PURE__ */ (0, import_element4.createElement)("span", null, (0, import_i18n2.sprintf)(
        /* translators: %s: the frame number, two digits. */
        (0, import_i18n2.__)("Negatif \u25B8 %s \u25B8 empty", "negatif-photos"),
        twoDigits(frame)
      )), /* @__PURE__ */ (0, import_element4.createElement)("span", null, (0, import_i18n2.__)("JPEG \xB7 PNG \xB7 WebP \xB7 AVIF", "negatif-photos"))),
      canUpload && /* @__PURE__ */ (0, import_element4.createElement)(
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
              take(file);
            }
          }
        }
      )
    );
  }

  // negatif-photos/src/photo-block/print.tsx
  var import_element5 = __toESM(require_element(), 1);
  var import_i18n3 = __toESM(require_i18n(), 1);
  function Print(props) {
    const sleeve = sleeveParts({
      seriesName: props.seriesName,
      frame: props.frame,
      place: props.place,
      year: props.year
    });
    const camera = cameraLine(props.media.media_details.image_meta ?? {});
    const source = props.media.media_details.sizes?.large?.source_url ?? props.media.source_url;
    return /* @__PURE__ */ (0, import_element5.createElement)("figure", { ...props.blockProps }, /* @__PURE__ */ (0, import_element5.createElement)(
      "img",
      {
        className: "negatif-photos-print" + (props.developing ? " is-developing" : ""),
        src: source,
        alt: props.description
      }
    ), /* @__PURE__ */ (0, import_element5.createElement)("figcaption", null, /* @__PURE__ */ (0, import_element5.createElement)("p", { className: "negatif-photos-sleeve" }, sleeve.missingSeries ? /* @__PURE__ */ (0, import_element5.createElement)("span", { className: "negatif-photos-sleeve-missing" }, (0, import_i18n3.__)("no series", "negatif-photos")) : sleeve.bold.map((part, index) => /* @__PURE__ */ (0, import_element5.createElement)(import_element5.Fragment, { key: index }, index > 0 && " \xB7 ", /* @__PURE__ */ (0, import_element5.createElement)("b", null, part))), sleeve.rest !== "" && ` \xB7 ${sleeve.rest}`, /* @__PURE__ */ (0, import_element5.createElement)("br", null), camera ?? /* @__PURE__ */ (0, import_element5.createElement)("span", { className: "negatif-photos-sleeve-missing" }, (0, import_i18n3.__)("No camera data", "negatif-photos")))));
  }

  // negatif-photos/src/photo-block/edit.tsx
  function Edit() {
    const blockProps = (0, import_block_editor2.useBlockProps)();
    const photograph = usePhotograph();
    const series = useSeriesInfo();
    const place = usePlace();
    const details = usePhotoDetails();
    const openedAt = useOpenedAt();
    const opened = (0, import_element6.useRef)(photograph.id);
    const members = frameMembers(series.members);
    const created = Number(
      photograph.media?.media_details.image_meta?.created_timestamp ?? 0
    );
    const taken = created > 0 ? created : gmtSeconds(details.dateGmt) ?? openedAt;
    const current = {
      id: details.postId,
      taken,
      date: gmtSeconds(details.dateGmt) ?? openedAt
    };
    if (photograph.loading) {
      return /* @__PURE__ */ (0, import_element6.createElement)("div", { ...blockProps }, /* @__PURE__ */ (0, import_element6.createElement)(import_components.Spinner, null));
    }
    if (photograph.media === null) {
      const others = members.filter((member) => member.id !== current.id);
      const last = lastMember(members, current.id);
      const neighbour = series.members.find(
        (member) => member.id === last?.id
      );
      return /* @__PURE__ */ (0, import_element6.createElement)("div", { ...blockProps }, /* @__PURE__ */ (0, import_element6.createElement)(
        Loader,
        {
          frame: series.id === null ? 1 : others.length + 1,
          neighbourMedia: neighbour?.featured_media ?? 0
        }
      ));
    }
    return /* @__PURE__ */ (0, import_element6.createElement)(
      Print,
      {
        media: photograph.media,
        blockProps,
        developing: photograph.id !== opened.current,
        description: details.meta.negatif_photos_description ?? "",
        seriesName: series.name,
        frame: series.id === null ? null : frameOf(members, current).frame,
        place: place.name,
        year: yearOf(
          photograph.media.media_details.image_meta?.created_timestamp,
          details.dateGmt,
          openedAt
        )
      }
    );
  }

  // negatif-photos/src/photo-block.tsx
  (0, import_blocks.registerBlockType)("negatif-photos/photo", {
    edit: Edit,
    save: () => null
  });
})();
