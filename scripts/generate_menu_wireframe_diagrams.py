"""
Generate Menu Diagrams and Wireframe Diagrams for each IAAIS user role.
Style: black & white, monospace, clean rectangles, no overlapping shapes.
Matches the reference style provided by the user.
"""

import os
import matplotlib.pyplot as plt
import matplotlib.patches as mpatches
from matplotlib.patches import FancyBboxPatch, Rectangle, Circle
from matplotlib.path import Path
import matplotlib.patches as patches

OUT_DIR = os.path.join(os.path.dirname(__file__), "..")
MONO = "DejaVu Sans Mono"


# ---------- drawing helpers ---------------------------------------------------

def box(ax, x, y, w, h, text, fontsize=10, bold=False, rounded=True):
    """Draw a rectangle (rounded by default) with centered text. No fill, black edge."""
    if rounded:
        patch = FancyBboxPatch(
            (x, y), w, h,
            boxstyle="round,pad=0.02,rounding_size=0.08",
            linewidth=1.2, edgecolor="black", facecolor="white",
        )
    else:
        patch = Rectangle(
            (x, y), w, h,
            linewidth=1.2, edgecolor="black", facecolor="white",
        )
    ax.add_patch(patch)
    weight = "bold" if bold else "normal"
    ax.text(x + w / 2, y + h / 2, text,
            ha="center", va="center",
            fontsize=fontsize, family=MONO, fontweight=weight)


def hline(ax, x1, x2, y):
    ax.plot([x1, x2], [y, y], color="black", linewidth=1.2)


def vline(ax, x, y1, y2):
    ax.plot([x, x], [y1, y2], color="black", linewidth=1.2)


def elbow(ax, x_trunk, y_top, y_bottom, x_right):
    """Draw the trunk-and-branch elbow: vertical trunk at x_trunk, horizontal branch at y_bottom to x_right."""
    vline(ax, x_trunk, y_bottom, y_top)
    hline(ax, x_trunk, x_right, y_bottom)


# ---------- menu diagram ------------------------------------------------------

def menu_diagram(title, root_label, items, filename):
    """
    items: list of tuples (label, sub_label). sub_label can be '' (no sub).
            The first item is treated like the 'Log In' row (paired with the system title).
    Produces a vertical stem with horizontal branches, each branch terminating
    in a left-box (label) and right-box (sub_label).
    """
    # Layout constants (all in inches / data units)
    fig_w = 12.0
    row_h = 1.0                     # vertical space per row
    top_pad = 1.4
    bot_pad = 0.6

    n = len(items)
    fig_h = top_pad + bot_pad + row_h * n + 0.6

    fig, ax = plt.subplots(figsize=(fig_w, fig_h))
    ax.set_xlim(0, fig_w)
    ax.set_ylim(0, fig_h)
    ax.set_aspect("equal")
    ax.axis("off")

    # Title
    ax.text(0.25, fig_h - 0.35, title,
            ha="left", va="center",
            fontsize=13, family=MONO, fontweight="bold")

    # Root box (centered-ish near top)
    root_w, root_h = 2.4, 0.55
    root_x = (fig_w - root_w) / 2 - 1.0
    root_y = fig_h - top_pad
    box(ax, root_x, root_y, root_w, root_h, root_label, fontsize=11, bold=True)

    # Trunk x position (slightly to the left; branches go right from it)
    trunk_x = 1.0
    # Row positions (top-down)
    first_row_y = root_y - 0.9
    label_w, label_h = 2.6, 0.55
    label_x = trunk_x + 0.0  # label box left edge starts right at trunk

    # Sub box position
    sub_x = label_x + label_w + 1.8   # gap between label and sub
    sub_w = 4.6
    sub_h = 0.55

    # Compute trunk extents
    top_trunk_y = first_row_y + label_h / 2
    # bottom trunk reaches the center of last row
    last_center_y = first_row_y - (n - 1) * row_h + label_h / 2
    # Draw trunk (vertical) from root box bottom down to last row center
    trunk_top = root_y  # connect visually down
    vline(ax, trunk_x, last_center_y, trunk_top)

    for i, (label, sub) in enumerate(items):
        cy = first_row_y - i * row_h  # box bottom y
        center_y = cy + label_h / 2

        # branch line from trunk to left edge of label box
        hline(ax, trunk_x, label_x, center_y)

        # label box
        box(ax, label_x, cy, label_w, label_h, label, fontsize=10, bold=True)

        if sub:
            # connector line from label to sub box
            hline(ax, label_x + label_w, sub_x, center_y)
            # compute sub_w based on text length (auto width)
            est_w = max(2.2, min(6.5, 0.11 * len(sub) + 1.0))
            box(ax, sub_x, cy, est_w, sub_h, sub, fontsize=9)

    plt.savefig(os.path.join(OUT_DIR, filename),
                dpi=180, bbox_inches="tight", facecolor="white")
    plt.close(fig)
    print(f"wrote {filename}")


# ---------- wireframe ---------------------------------------------------------

def wireframe(title, sidebar_items, main_sections, filename, sidebar_footer=None):
    """
    Generate a dashboard-style wireframe.
    sidebar_items: list of nav labels (strings)
    main_sections: list of dicts describing rows.
      Each dict has keys:
        type: 'top_bar' | 'cards' | 'panel' | 'chart_pair' | 'table' | 'form'
        ... type-specific fields
    sidebar_footer: optional list of labels at bottom of sidebar
    """
    fig_w, fig_h = 14.0, 8.5
    fig, ax = plt.subplots(figsize=(fig_w, fig_h))
    ax.set_xlim(0, fig_w)
    ax.set_ylim(0, fig_h)
    ax.set_aspect("equal")
    ax.axis("off")

    # Outer frame (outer wireframe bounds) drawn as a rectangle
    box(ax, 0.2, 0.2, fig_w - 0.4, fig_h - 0.9, "", rounded=False)

    # Title
    ax.text(0.3, fig_h - 0.35, title,
            ha="left", va="center",
            fontsize=13, family=MONO, fontweight="bold")

    # Sidebar
    sb_x, sb_y = 0.4, 0.4
    sb_w, sb_h = 2.5, fig_h - 1.3
    # sidebar dividing line
    vline(ax, sb_x + sb_w, sb_y, sb_y + sb_h)

    # Logo circle
    logo_cx, logo_cy, logo_r = sb_x + sb_w / 2, sb_y + sb_h - 0.8, 0.45
    ax.add_patch(Circle((logo_cx, logo_cy), logo_r,
                        fill=False, edgecolor="black", linewidth=1.2))
    ax.text(logo_cx, logo_cy, "LOGO",
            ha="center", va="center", fontsize=9, family=MONO)
    ax.text(logo_cx, logo_cy - logo_r - 0.25, "SLCB — IAAIS",
            ha="center", va="center", fontsize=9, family=MONO, fontweight="bold")

    # Sidebar nav buttons
    btn_w, btn_h = 2.1, 0.45
    btn_x = sb_x + (sb_w - btn_w) / 2
    btn_top = logo_cy - logo_r - 0.7
    for i, item in enumerate(sidebar_items):
        y = btn_top - i * (btn_h + 0.18) - btn_h
        box(ax, btn_x, y, btn_w, btn_h, item, fontsize=9, rounded=False)

    # Sidebar footer buttons
    if sidebar_footer:
        foot_top = sb_y + (len(sidebar_footer)) * (btn_h + 0.18)
        for i, item in enumerate(sidebar_footer):
            y = sb_y + 0.2 + i * (btn_h + 0.18)
            box(ax, btn_x, y, btn_w, btn_h, item, fontsize=9, rounded=False)

    # Main content area
    mx = sb_x + sb_w + 0.3
    mw = fig_w - mx - 0.5
    my_top = sb_y + sb_h - 0.1
    cursor_y = my_top  # top-down cursor

    for sec in main_sections:
        t = sec["type"]
        if t == "top_bar":
            # page title + action buttons row
            title_text = sec.get("title", "")
            buttons = sec.get("buttons", [])
            row_h = 0.5
            cursor_y -= 0.2
            ax.text(mx + 0.1, cursor_y - row_h / 2, title_text,
                    ha="left", va="center",
                    fontsize=11, family=MONO, fontweight="bold")
            # buttons aligned right
            bx = mx + mw
            for btn in reversed(buttons):
                bw = max(1.2, 0.11 * len(btn) + 0.6)
                bx -= bw
                box(ax, bx, cursor_y - row_h, bw, row_h, btn, fontsize=8, rounded=False)
                bx -= 0.15
            cursor_y -= row_h + 0.25

        elif t == "cards":
            # row of equal-width stat cards
            cards = sec["cards"]
            card_h = sec.get("h", 1.1)
            gap = 0.2
            n = len(cards)
            cw = (mw - gap * (n - 1)) / n
            for i, c in enumerate(cards):
                x = mx + i * (cw + gap)
                y = cursor_y - card_h
                box(ax, x, y, cw, card_h, "", rounded=True)
                # label at top-left of card
                ax.text(x + 0.2, y + card_h - 0.25, c,
                        ha="left", va="center",
                        fontsize=9, family=MONO, fontweight="bold")
            cursor_y -= card_h + 0.25

        elif t == "panel":
            # a wide labeled panel
            label = sec["label"]
            h = sec.get("h", 1.3)
            inner = sec.get("inner", [])
            x, y = mx, cursor_y - h
            box(ax, x, y, mw, h, "", rounded=True)
            ax.text(x + 0.2, y + h - 0.25, label,
                    ha="left", va="center",
                    fontsize=10, family=MONO, fontweight="bold")
            # divider under label
            hline(ax, x + 0.15, x + mw - 0.15, y + h - 0.45)
            # inner sub-boxes
            if inner:
                n = len(inner)
                gap = 0.2
                iw = (mw - 0.4 - gap * (n - 1)) / n
                ih = h - 0.95
                for i, tx in enumerate(inner):
                    bx = x + 0.2 + i * (iw + gap)
                    by = y + 0.2
                    box(ax, bx, by, iw, ih, tx, fontsize=9, rounded=True)
            cursor_y -= h + 0.25

        elif t == "chart_pair":
            # two side-by-side chart placeholders with X through them
            titles = sec["titles"]
            h = sec.get("h", 2.1)
            gap = 0.25
            cw = (mw - gap) / 2
            for i, t_ in enumerate(titles):
                x = mx + i * (cw + gap)
                y = cursor_y - h
                box(ax, x, y, cw, h, "", rounded=True)
                ax.text(x + 0.2, y + h - 0.25, t_,
                        ha="left", va="center",
                        fontsize=9, family=MONO, fontweight="bold")
                hline(ax, x + 0.15, x + cw - 0.15, y + h - 0.45)
                # X placeholder inside
                inner_pad = 0.25
                x1, x2 = x + inner_pad, x + cw - inner_pad
                y1, y2 = y + inner_pad, y + h - 0.6
                ax.plot([x1, x2], [y1, y2], color="black", linewidth=1.0)
                ax.plot([x1, x2], [y2, y1], color="black", linewidth=1.0)
            cursor_y -= h + 0.25

        elif t == "table":
            # a mock table: header row + rows of dashes
            label = sec.get("label", "")
            h = sec.get("h", 2.2)
            cols = sec.get("cols", ["Col A", "Col B", "Col C", "Col D"])
            x, y = mx, cursor_y - h
            box(ax, x, y, mw, h, "", rounded=True)
            if label:
                ax.text(x + 0.2, y + h - 0.25, label,
                        ha="left", va="center",
                        fontsize=10, family=MONO, fontweight="bold")
                hline(ax, x + 0.15, x + mw - 0.15, y + h - 0.45)
                header_y = y + h - 0.75
            else:
                header_y = y + h - 0.35
            # column headers
            n = len(cols)
            col_w = (mw - 0.4) / n
            for i, c in enumerate(cols):
                ax.text(x + 0.2 + i * col_w + col_w / 2, header_y, c,
                        ha="center", va="center",
                        fontsize=9, family=MONO, fontweight="bold")
            # divider under header
            hline(ax, x + 0.15, x + mw - 0.15, header_y - 0.2)
            # mock rows
            row_count = sec.get("rows", 4)
            row_h = (header_y - 0.2 - (y + 0.25)) / max(row_count, 1)
            for r in range(row_count):
                ry = header_y - 0.2 - (r + 1) * row_h + row_h / 2
                for i in range(n):
                    cx = x + 0.2 + i * col_w + col_w / 2
                    ax.text(cx, ry, "— — —",
                            ha="center", va="center",
                            fontsize=8, family=MONO, color="black")
            cursor_y -= h + 0.25

        elif t == "form":
            # form with labeled field rows
            label = sec.get("label", "")
            fields = sec["fields"]
            row_h_field = 0.5
            head_space = 0.55 if label else 0.2
            h = head_space + row_h_field * len(fields) + 0.3
            x, y = mx, cursor_y - h
            box(ax, x, y, mw, h, "", rounded=True)
            if label:
                ax.text(x + 0.2, y + h - 0.25, label,
                        ha="left", va="center",
                        fontsize=10, family=MONO, fontweight="bold")
                hline(ax, x + 0.15, x + mw - 0.15, y + h - 0.45)
            for i, f in enumerate(fields):
                fy = y + h - head_space - (i + 1) * row_h_field + 0.1
                ax.text(x + 0.25, fy + row_h_field / 2 - 0.1, f + ":",
                        ha="left", va="center",
                        fontsize=9, family=MONO)
                # input rectangle
                ix = x + 2.2
                iw = mw - 2.5
                box(ax, ix, fy, iw, row_h_field - 0.15, "", rounded=False)
            cursor_y -= h + 0.25

    plt.savefig(os.path.join(OUT_DIR, filename),
                dpi=180, bbox_inches="tight", facecolor="white")
    plt.close(fig)
    print(f"wrote {filename}")


# ---------- role definitions --------------------------------------------------

ADMIN_MENU = [
    ("Log In",             "IAAIS for SLCB"),
    ("Dashboard",          "View, Filter"),
    ("User Management",    "View, Search, Add, Edit, Reset Password, Deactivate"),
    ("Departments",        "View, Search, Add, Edit, Delete"),
    ("Programs",           "View, Filter, Add, Edit, Delete"),
    ("Academic Periods",   "View, Add, Edit, Toggle Active, Delete"),
    ("Document Categories","View, Search, Add, Edit, Delete"),
    ("Log Out",            ""),
]

DEAN_MENU = [
    ("Log In",           "IAAIS for SLCB"),
    ("Dashboard",        "View, Filter"),
    ("Documents",        "View, Search, Filter, Download, Accept, Return"),
    ("Reports",          "Generate, View, Download (PDF/Excel), Delete"),
    ("Activity Logs",    "View, Filter, Search"),
    ("Notifications",    "View, Mark Read"),
    ("Log Out",          ""),
]

CHAIR_MENU = [
    ("Log In",        "IAAIS for SLCB"),
    ("Dashboard",     "View, Filter"),
    ("Documents",     "View, Search, Filter, Review, Approve, Return, Transmit"),
    ("Notifications", "View, Mark Read"),
    ("Log Out",       ""),
]

FACULTY_MENU = [
    ("Log In",       "IAAIS for SLCB"),
    ("Dashboard",    "View My Submissions"),
    ("My Documents", "View, Search, Upload, Resubmit, Download"),
    ("Notifications","View, Mark Read"),
    ("Log Out",      ""),
]


# ---------- wireframe definitions --------------------------------------------

def build_all():
    # ====== MENU DIAGRAMS ======
    menu_diagram("Menu Diagram — Admin",        "ADMIN",        ADMIN_MENU,   "iaais_menu_admin.png")
    menu_diagram("Menu Diagram — Dean",         "DEAN",         DEAN_MENU,    "iaais_menu_dean.png")
    menu_diagram("Menu Diagram — Program Chair","PROGRAM CHAIR",CHAIR_MENU,   "iaais_menu_chair.png")
    menu_diagram("Menu Diagram — Faculty",      "FACULTY",      FACULTY_MENU, "iaais_menu_faculty.png")

    # ====== WIREFRAMES ======

    # --- Admin wireframe: dashboard with user stats + reference data counts
    wireframe(
        title="Wireframe Diagram — Admin Dashboard",
        sidebar_items=[
            "Dashboard",
            "User Management",
            "Departments",
            "Programs",
            "Academic Periods",
            "Document Categories",
        ],
        sidebar_footer=["Logout"],
        main_sections=[
            {"type": "top_bar", "title": "Admin Dashboard",
             "buttons": ["FILTER", "EXPORT CSV"]},
            {"type": "cards",
             "cards": ["TOTAL USERS", "ACTIVE USERS", "INACTIVE USERS"]},
            {"type": "cards",
             "cards": ["ADMIN", "DEAN", "PROGRAM CHAIR", "FACULTY"]},
            {"type": "panel", "label": "Reference Data Summary",
             "inner": ["Departments", "Programs", "Academic Periods", "Document Categories"],
             "h": 1.3},
            {"type": "table", "label": "Recent Activity (Last 10)",
             "cols": ["Timestamp", "User", "Action", "Subject"],
             "rows": 3, "h": 2.0},
        ],
        filename="iaais_wireframe_admin.png",
    )

    # --- Dean wireframe: dashboard with documents/status + compliance + activity feed
    wireframe(
        title="Wireframe Diagram — Dean Dashboard",
        sidebar_items=[
            "Dashboard",
            "Documents",
            "Reports",
            "Activity Logs",
        ],
        sidebar_footer=["Logout"],
        main_sections=[
            {"type": "top_bar", "title": "Dean Dashboard",
             "buttons": ["FILTER", "GENERATE REPORT"]},
            {"type": "cards",
             "cards": ["TOTAL DOCUMENTS", "PENDING ACCEPTANCE", "ACCEPTED", "RETURNED"]},
            {"type": "panel", "label": "Submission Compliance (Active Period)",
             "inner": ["BSIT", "BSBA", "BSED", "BSCRIM"], "h": 1.3},
            {"type": "chart_pair",
             "titles": ["Documents per Program", "Recent Workflow Activity"],
             "h": 2.0},
        ],
        filename="iaais_wireframe_dean.png",
    )

    # --- Program Chair wireframe: pending review + stats
    wireframe(
        title="Wireframe Diagram — Program Chair Dashboard",
        sidebar_items=[
            "Dashboard",
            "Documents",
        ],
        sidebar_footer=["Logout"],
        main_sections=[
            {"type": "top_bar", "title": "Program Chair Dashboard",
             "buttons": ["FILTER"]},
            {"type": "cards",
             "cards": ["PENDING REVIEW", "TRANSMITTED", "RETURNED", "ACCEPTED"]},
            {"type": "panel", "label": "Program Submission Stats (Current Semester)",
             "inner": ["Submitted", "Approved", "Transmitted", "Accepted"], "h": 1.3},
            {"type": "table", "label": "Documents Awaiting Review",
             "cols": ["Title", "Category", "Faculty", "Date"],
             "rows": 4, "h": 2.2},
        ],
        filename="iaais_wireframe_chair.png",
    )

    # --- Faculty wireframe: my submissions + statuses
    wireframe(
        title="Wireframe Diagram — Faculty Dashboard",
        sidebar_items=[
            "Dashboard",
            "My Documents",
        ],
        sidebar_footer=["Logout"],
        main_sections=[
            {"type": "top_bar", "title": "Faculty Dashboard",
             "buttons": ["UPLOAD DOCUMENT"]},
            {"type": "cards",
             "cards": ["MY SUBMISSIONS", "DRAFT", "SUBMITTED", "RETURNED", "ACCEPTED"]},
            {"type": "panel", "label": "Most Recent Document — Action Needed",
             "inner": ["Title", "Status", "Next Action"], "h": 1.3},
            {"type": "table", "label": "My Documents",
             "cols": ["Title", "Category", "Status", "Date"],
             "rows": 4, "h": 2.2},
        ],
        filename="iaais_wireframe_faculty.png",
    )


if __name__ == "__main__":
    build_all()
