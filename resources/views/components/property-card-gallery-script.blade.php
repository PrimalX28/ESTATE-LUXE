<script>
    (() => {
        const renderGallery = (gallery, requestedIndex) => {
            const images = Array.from(gallery.querySelectorAll("[data-property-gallery-image]"));
            const availableImages = images.filter((image) => image.dataset.galleryFailed !== "true");
            const fallback = gallery.querySelector("[data-image-fallback]");
            const previousButton = gallery.querySelector('[data-property-gallery-step="-1"]');
            const nextButton = gallery.querySelector('[data-property-gallery-step="1"]');
            const dots = Array.from(gallery.querySelectorAll("[data-property-gallery-dot]"));

            if (availableImages.length === 0) {
                images.forEach((image) => { image.hidden = true; });
                if (fallback) fallback.hidden = false;
                if (previousButton) previousButton.disabled = true;
                if (nextButton) nextButton.disabled = true;
                dots.forEach((dot) => { dot.disabled = true; });
                return;
            }

            const activeImage = availableImages.find(
                (image) => Number(image.dataset.galleryIndex) === requestedIndex
            ) || availableImages[0];
            const activeIndex = Number(activeImage.dataset.galleryIndex);

            images.forEach((image) => {
                image.hidden = image !== activeImage;
            });
            if (fallback) fallback.hidden = true;
            gallery.dataset.activeIndex = String(activeIndex);

            dots.forEach((dot) => {
                const index = Number(dot.dataset.propertyGalleryDot);
                const isAvailable = availableImages.some(
                    (image) => Number(image.dataset.galleryIndex) === index
                );
                dot.disabled = !isAvailable;
                dot.setAttribute("aria-current", index === activeIndex ? "true" : "false");
            });

            const cannotNavigate = availableImages.length < 2;
            if (previousButton) previousButton.disabled = cannotNavigate;
            if (nextButton) nextButton.disabled = cannotNavigate;
        };

        document.addEventListener("click", (event) => {
            const control = event.target.closest("[data-property-gallery-step], [data-property-gallery-dot]");
            if (!control) return;

            const gallery = control.closest("[data-property-gallery]");
            if (!gallery) return;

            const availableImages = Array.from(gallery.querySelectorAll("[data-property-gallery-image]"))
                .filter((image) => image.dataset.galleryFailed !== "true");
            if (availableImages.length < 2) return;

            event.preventDefault();
            event.stopPropagation();

            const activeIndex = Number(gallery.dataset.activeIndex || "0");
            const currentPosition = availableImages.findIndex(
                (image) => Number(image.dataset.galleryIndex) === activeIndex
            );
            let requestedIndex;

            if (control.hasAttribute("data-property-gallery-step")) {
                const step = Number(control.dataset.propertyGalleryStep);
                const nextPosition = (Math.max(currentPosition, 0) + step + availableImages.length) % availableImages.length;
                requestedIndex = Number(availableImages[nextPosition].dataset.galleryIndex);
            } else {
                requestedIndex = Number(control.dataset.propertyGalleryDot);
            }

            renderGallery(gallery, requestedIndex);
        });

        document.addEventListener("submit", async (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.matches("[data-favorite-form]")) return;

            event.preventDefault();

            const button = form.querySelector(".estate-property-card__favorite-button");
            const status = form.querySelector("[data-favorite-status]");
            if (!button || !status || button.disabled) return;

            button.disabled = true;
            status.removeAttribute("role");
            status.textContent = "";

            try {
                const response = await fetch(form.action, {
                    method: "POST",
                    credentials: "same-origin",
                    headers: {
                        "X-Requested-With": "XMLHttpRequest",
                        Accept: "application/json",
                    },
                    body: new FormData(form),
                });
                if (!response.ok) throw new Error(`Favorite request failed (${response.status}).`);

                const result = await response.json();
                if (typeof result.is_favorite !== "boolean") {
                    throw new Error("Invalid favorite response.");
                }

                const isFavorite = result.is_favorite;
                const title = form.dataset.propertyTitle || "property";
                form.action = isFavorite ? form.dataset.destroyUrl : form.dataset.storeUrl;

                let methodOverride = form.querySelector('input[name="_method"]');
                if (isFavorite && !methodOverride) {
                    methodOverride = document.createElement("input");
                    methodOverride.type = "hidden";
                    methodOverride.name = "_method";
                    form.append(methodOverride);
                }
                if (isFavorite) {
                    methodOverride.value = "DELETE";
                } else if (methodOverride) {
                    methodOverride.remove();
                }

                button.setAttribute("aria-pressed", String(isFavorite));
                button.setAttribute(
                    "aria-label",
                    isFavorite
                        ? `Remove ${title} from My Favorites`
                        : `Save ${title} to My Favorites`
                );
                button.title = isFavorite ? "Remove from My Favorites" : "Save to My Favorites";
                status.textContent = isFavorite
                    ? "Saved to My Favorites."
                    : "Removed from My Favorites.";
            } catch (error) {
                status.setAttribute("role", "alert");
                status.textContent = "Could not update this favorite. Please try again.";
            } finally {
                button.disabled = false;
            }
        });

        document.addEventListener("error", (event) => {
            const image = event.target;
            if (!(image instanceof HTMLImageElement) || !image.matches("[data-property-gallery-image]")) return;

            const gallery = image.closest("[data-property-gallery]");
            if (!gallery) return;

            image.dataset.galleryFailed = "true";
            renderGallery(gallery, Number(gallery.dataset.activeIndex || "0"));
        }, true);

        document.querySelectorAll("[data-property-gallery]").forEach((gallery) => {
            gallery.querySelectorAll("[data-property-gallery-image]").forEach((image) => {
                if (image.complete && image.naturalWidth === 0) {
                    image.dataset.galleryFailed = "true";
                }
            });
            renderGallery(gallery, Number(gallery.dataset.activeIndex || "0"));
        });
    })();
</script>
