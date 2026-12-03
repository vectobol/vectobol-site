export async function loadCollaborators() {

    const language = (
        document.documentElement.lang || "fr"
    ).toLowerCase().split("-")[0];

    const lang = ["fr", "en", "es"].includes(language)
        ? language
        : "fr";

    const response = await fetch(
        `/wp-json/vectobol/v1/collaborators?lang=${lang}`
    );

    if (!response.ok) {
        throw new Error(
            `HTTP ${response.status}`
        );
    }

    return await response.json();

}