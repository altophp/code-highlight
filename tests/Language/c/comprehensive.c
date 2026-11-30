/*
 * Comprehensive C17 fixture.
 */
#include <stdbool.h>
#include <stdint.h>
#include <stdio.h>
#include <stdlib.h>
#include <string.h>
#include "config.h"

#define BUFFER_SIZE 256
#define MIN(a, b) ((a) < (b) ? (a) : (b))
#define UNUSED(x) (void)(x)
#define STRINGIFY(x) #x
#define CONCAT(a, b) a##b
#define LOG(fmt, ...) fprintf(stderr, fmt "\n", __VA_ARGS__)

/** A singly linked list node. */
typedef struct node {
    int value;
    struct node *next;
} node_t;

typedef enum {
    STATE_IDLE,
    STATE_RUNNING = 1 << 2,
    STATE_DONE,
} state_t;

typedef int (*compare_fn)(const void *left, const void *right);
typedef unsigned char byte_t, *byte_ptr;
typedef double matrix_t[4][4];

union value {
    int32_t i;
    float f;
    unsigned char bytes[sizeof(float)];
};

struct point {
    double x, y;
    unsigned visible : 1;
};

enum color { RED, GREEN, BLUE };

static const char *const names[] = { "red", "green", "blue" };
extern int global_counter;
_Thread_local static int tls_value = 0;
static _Atomic long hits;

_Static_assert(sizeof(int) >= 4, "int must be at least 32 bits");

/* Forward declarations */
static int compare_ints(const void *left, const void *right);
node_t *list_push(node_t *head, int value);

static inline int square(int n) { return n * n; }

_Noreturn void fatal(const char *restrict message) {
    fputs(message, stderr);
    exit(EXIT_FAILURE);
}

node_t *list_push(node_t *head, int value) {
    node_t *node = malloc(sizeof *node);
    if (node == NULL) {
        fatal("out of memory");
    }
    node->value = value;
    node->next = head;
    return node;
}

static int compare_ints(const void *left, const void *right) {
    const int a = *(const int *)left;
    const int b = *(const int *)right;
    return (a > b) - (a < b);
}

size_t count_words(const char *text) {
    size_t count = 0;
    bool in_word = false;
    for (const char *p = text; *p != '\0'; ++p) {
        if (*p == ' ' || *p == '\t' || *p == '\n') {
            in_word = false;
        } else if (!in_word) {
            in_word = true;
            count++;
        }
    }
    return count;
}

void literals(void) {
    int decimal = 42;
    int octal = 0755;
    unsigned hex = 0xFFu;
    long long big = 1234567890123LL;
    unsigned long long mask = 0xFFFF'FFFFull;
    int binary = 0b1010;
    double pi = 3.14159;
    float small = 1.5e-3f;
    double hex_float = 0x1.8p3;
    char newline = '\n';
    char quote = '\'';
    wchar_t wide = L'x';
    const char *escaped = "tab\there \"quoted\" \\ \x41\101";
    const char *utf8 = u8"café";
    const char16_t *utf16 = u"utf-16";
    const char32_t *utf32 = U"utf-32";
    const wchar_t *wide_text = L"wide";
    const char *joined = "first "
                         "second";
    UNUSED(decimal); UNUSED(octal); UNUSED(hex); UNUSED(big);
}

int process(struct point *points, size_t length, compare_fn compare) {
    struct point origin = { .x = 0.0, .y = 0.0, .visible = 1 };
    struct point *last = &points[length - 1];
    enum color shade = GREEN;
    state_t state = STATE_IDLE;
    char buffer[BUFFER_SIZE];

    switch (state) {
    case STATE_IDLE:
        state = STATE_RUNNING;
        break;
    case STATE_RUNNING:
    default:
        goto cleanup;
    }

    do {
        snprintf(buffer, sizeof buffer, "%s: %f", names[shade], last->x);
    } while (0);

    int total = MIN(square(3), (int)length);
    total += _Alignof(double) + alignof(max_align_t);
    qsort(points, length, sizeof(struct point), compare);
    printf("%s at line %d in %s\n", __func__, __LINE__, __FILE__);
    LOG("total=%d", total);

cleanup:
    origin.visible = 0;
    return total > 0 ? total : -1;
}

int main(int argc, char *argv[]) {
    FILE *file = fopen(argc > 1 ? argv[1] : "input.txt", "r");
    if (!file) {
        perror("fopen");
        return EXIT_FAILURE;
    }
    node_t *list = NULL;
    for (int i = 0; i < 3; i++) {
        list = list_push(list, i);
    }
    int values[] = { 3, 1, 2 };
    qsort(values, 3, sizeof values[0], compare_ints);
    fclose(file);
    return EXIT_SUCCESS;
}
