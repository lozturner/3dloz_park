import streamlit as st
import streamlit.components.v1 as components
from pathlib import Path

st.set_page_config(
    page_title="Endurance · AI Brain Room",
    page_icon="🧠",
    layout="wide",
)

st.markdown(
    """
    <style>
    .block-container {padding-top: 1rem; padding-bottom: 0rem; max-width: 100%;}
    header {visibility: hidden;}
    footer {visibility: hidden;}
    .stApp {background-color: #000;}
    h1, h3, p {color: #e8f4ff;}
    </style>
    """,
    unsafe_allow_html=True,
)

st.title("🧠 Endurance · AI Brain Room")
st.caption(
    "A 3D cabin inspired by the *Endurance* from *Interstellar*, "
    "with a pulsing neural AI brain floating at its core. "
    "Drag to orbit · scroll to zoom · right-click to pan."
)

HTML_PATH = Path(__file__).parent / "brain_room.html"
components.html(HTML_PATH.read_text(encoding="utf-8"), height=780, scrolling=False)

with st.expander("About this scene"):
    st.markdown(
        """
        - **The room** is a ring-segment of the Endurance: a rotating habitat with
          12 trapezoidal bulkhead panels, recessed floor lights and a port window
          looking out onto a starfield.
        - **The brain** is a procedural neural cluster — an icosahedral core with
          hundreds of synaptic nodes and glowing axon lines pulsing with data.
        - **TARS** stands beside it as a nod to the film's monolithic AI.
        - Lighting uses a warm cabin glow + a cold cyan rim from the brain, so the
          mood shifts depending on your orbit angle.
        """
    )
